<?php

namespace Tests\Feature;

use App\Services\AiNewsroom\Contracts\DnsResolverInterface;
use App\Services\AiNewsroom\UrlSecurityValidator;
use App\Services\Portal\VideoMetadataFetcher;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Tests\TestCase;

class SsrfSecurityTest extends TestCase
{
    private function makeValidator(callable $resolverFn): UrlSecurityValidator
    {
        $resolver = new class($resolverFn) implements DnsResolverInterface
        {
            /** @var callable */
            private $fn;

            public function __construct(callable $fn)
            {
                $this->fn = $fn;
            }

            public function resolve(string $host): array
            {
                return ($this->fn)($host);
            }
        };

        return new UrlSecurityValidator($resolver);
    }

    public function test_a_and_b_public_ipv4_and_ipv6_destinations_are_accepted(): void
    {
        $validator = $this->makeValidator(fn (string $host): array => match ($host) {
            'v4.example.com' => ['93.184.216.34'],
            'v6.example.com' => ['2606:2800:220:1:248:1893:25c8:1946'],
            default => [],
        });

        $this->assertTrue($validator->isSafeUrl('https://93.184.216.34/feed.xml'));
        $this->assertTrue($validator->isSafeUrl('https://[2606:2800:220:1:248:1893:25c8:1946]/feed.xml'));
        $this->assertTrue($validator->isSafeUrl('https://v4.example.com/rss'));
        $this->assertTrue($validator->isSafeUrl('https://v6.example.com/atom'));
    }

    public function test_c_and_d_private_and_loopback_ipv4_destinations_are_rejected(): void
    {
        $validator = $this->makeValidator(fn () => []);

        foreach ([
            'http://10.0.0.1/rss',
            'http://172.16.0.5/rss',
            'http://192.168.1.10/rss',
            'http://100.64.0.1/rss',
            'http://169.254.169.254/latest/meta-data/',
            'http://127.0.0.1/admin',
            'http://127.0.1.1/admin',
            'http://0.0.0.0/',
        ] as $url) {
            $this->assertFalse($validator->isSafeUrl($url), "Expected {$url} to be rejected.");
        }
    }

    public function test_e_f_and_g_private_loopback_and_v4_mapped_ipv6_are_rejected(): void
    {
        $validator = $this->makeValidator(fn (string $host): array => match ($host) {
            'ula.example.com' => ['fd00:ec2::254'],
            'mapped.example.com' => ['::ffff:127.0.0.1'],
            default => [],
        });

        foreach ([
            'http://[::1]/',
            'http://[::]/',
            'http://[fc00::1]/',
            'http://[fd00:ec2::254]/latest/meta-data/',
            'http://[fe80::1]/',
            'http://[ff02::1]/',
            'http://[::ffff:127.0.0.1]/',
            'http://[::ffff:10.0.0.5]/',
            'http://[::ffff:169.254.169.254]/',
            'https://ula.example.com/feed',
            'https://mapped.example.com/feed',
        ] as $url) {
            $this->assertFalse($validator->isSafeUrl($url), "Expected {$url} to be rejected.");
        }
    }

    public function test_h_and_i_mixed_dns_addresses_and_dns_failures_fail_closed(): void
    {
        $validator = $this->makeValidator(fn (string $host): array => match ($host) {
            'mixed-v4.example.com' => ['93.184.216.34', '10.0.0.5'],
            'mixed-v6.example.com' => ['93.184.216.34', 'fd00::1'],
            'empty.example.com' => [],
            default => [],
        });

        $this->assertFalse($validator->isSafeUrl('https://mixed-v4.example.com/rss'));
        $this->assertFalse($validator->isSafeUrl('https://mixed-v6.example.com/rss'));
        $this->assertFalse($validator->isSafeUrl('https://empty.example.com/rss'));
    }

    public function test_j_k_and_l_malformed_encoded_unsupported_ports_protocols_and_credentials_rejected(): void
    {
        $validator = $this->makeValidator(fn () => ['93.184.216.34']);

        foreach ([
            // Malformed / encoded / obfuscated
            'http://2130706433/',
            'http://0x7f000001/',
            'http://0177.0.0.1/',
            'http://%31%32%37.0.0.1/',
            'http://localhost/',
            'http://localhost.localdomain/',
            'http://metadata.google.internal/computeMetadata/v1/',
            'http://service.internal/feed',
            'https://93.184.216.34:8080/feed',
            "https://93.184.216.34/\nHeader-Inject",
            // Unsupported protocols
            'file:///etc/passwd',
            'ftp://93.184.216.34/feed.xml',
            'gopher://127.0.0.1:6379/_INFO',
            'data:text/plain;base64,SGVsbG8=',
            'javascript:alert(1)',
            // Embedded credentials
            'https://user:pass@93.184.216.34/feed.xml',
            'https://admin@93.184.216.34/feed.xml',
        ] as $url) {
            $this->assertFalse($validator->isSafeUrl($url), "Expected {$url} to be rejected.");
        }
    }

    public function test_m_and_n_redirects_to_private_ips_are_blocked_and_hops_limited(): void
    {
        $validator = $this->makeValidator(fn (string $host): array => match ($host) {
            'public.example.com' => ['93.184.216.34'],
            'hop1.example.com', 'hop2.example.com', 'hop3.example.com', 'hop4.example.com', 'hop5.example.com' => ['93.184.216.34'],
            default => [],
        });

        Http::fake([
            'https://public.example.com/start' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest/meta-data/']),
            'https://hop1.example.com/*' => Http::response('', 302, ['Location' => 'https://hop2.example.com/2']),
            'https://hop2.example.com/*' => Http::response('', 302, ['Location' => 'https://hop3.example.com/3']),
            'https://hop3.example.com/*' => Http::response('', 302, ['Location' => 'https://hop4.example.com/4']),
            'https://hop4.example.com/*' => Http::response('', 302, ['Location' => 'https://hop5.example.com/5']),
            'https://hop5.example.com/*' => Http::response('<rss></rss>', 200),
        ]);

        // Redirect to private IP blocked
        try {
            $validator->safeHttpGet('https://public.example.com/start');
            $this->fail('Expected redirect to metadata IP to be blocked.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Blocked', $e->getMessage());
        }

        // Redirect hop limit enforced (maxRedirects = 3)
        try {
            $validator->safeHttpGet('https://hop1.example.com/1', [], 15, 3);
            $this->fail('Expected too many redirects exception.');
        } catch (InvalidArgumentException $e) {
            $this->assertStringContainsString('Too many redirects', $e->getMessage());
        }
    }

    public function test_o_p_and_q_transport_receives_ip_pinning_tls_verification_and_prevents_dns_rebinding(): void
    {
        $resolveCalls = 0;
        $validator = $this->makeValidator(function (string $host) use (&$resolveCalls): array {
            $resolveCalls++;

            // Simulate DNS rebinding: first lookup returns public IP, second lookup returns loopback!
            return $resolveCalls === 1 ? ['93.184.216.34'] : ['127.0.0.1'];
        });

        Http::fake([
            'https://news.example.com/rss.xml' => Http::response('<rss version="2.0"><channel></channel></rss>', 200, [
                'Content-Type' => 'application/rss+xml',
            ]),
        ]);

        $response = $validator->safeHttpGet('https://news.example.com/rss.xml');
        $this->assertTrue($response->successful());

        // Single request must perform DNS resolution ONCE and pin via CURLOPT_RESOLVE
        $this->assertSame(1, $resolveCalls);

        $trace = $validator->getLastTransportTrace();
        $this->assertCount(1, $trace);
        $this->assertSame('news.example.com', $trace[0]['host']);
        $this->assertSame(443, $trace[0]['port']);
        $this->assertSame('93.184.216.34', $trace[0]['pinned_ip']);

        $curl = $trace[0]['curl'];
        $this->assertSame(['news.example.com:443:93.184.216.34'], $curl[CURLOPT_RESOLVE]);
        $this->assertTrue($curl[CURLOPT_SSL_VERIFYPEER]);
        $this->assertSame(2, $curl[CURLOPT_SSL_VERIFYHOST]);
        $this->assertSame('', $curl[CURLOPT_PROXY]);

        // Verify Http::recorded() received the pinned URL (original hostname preserved for TLS SNI/Host)
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://news.example.com/rss.xml';
        });

        // If the server redirects back to the same host after DNS rebinds to 127.0.0.1, the second hop is blocked!
        Http::fake([
            'https://rebind.example.com/step1' => Http::response('', 302, ['Location' => 'https://rebind.example.com/step2']),
            'https://rebind.example.com/step2' => Http::response('secret', 200),
        ]);

        $resolveCalls = 0;
        $this->expectException(InvalidArgumentException::class);
        $validator->safeHttpGet('https://rebind.example.com/step1');
    }

    public function test_video_metadata_fetcher_blocks_ssrf_urls(): void
    {
        Http::fake();

        $fetcher = new VideoMetadataFetcher($this->makeValidator(fn () => []));
        $result = $fetcher->fetch('http://169.254.169.254/latest/meta-data/');

        $this->assertNull($result['title']);
        $this->assertNull($result['thumbnail_url']);
        Http::assertNothingSent();
    }
}
