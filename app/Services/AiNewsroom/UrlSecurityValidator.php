<?php

namespace App\Services\AiNewsroom;

use App\Services\AiNewsroom\Contracts\DnsResolverInterface;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class UrlSecurityValidator
{
    private const DEFAULT_ALLOWED_PORTS = [80, 443];

    private const DEFAULT_MAX_BYTES = 5_242_880; // 5 MB

    private const BLOCKED_HOSTS = [
        'localhost',
        'localhost.localdomain',
        'ip6-localhost',
        'ip6-loopback',
        '127.0.0.1',
        '::1',
        '0.0.0.0',
        '169.254.169.254',
        'metadata.google.internal',
        'metadata.goog',
        'instance-data',
    ];

    private const BLOCKED_HOST_SUFFIXES = [
        '.local',
        '.internal',
        '.localhost',
        '.localdomain',
        '.arpa',
        '.lan',
        '.home',
    ];

    private const PROHIBITED_IPV4_CIDRS = [
        '0.0.0.0/8',       // Unspecified / current network
        '10.0.0.0/8',      // RFC 1918 private
        '100.64.0.0/10',   // RFC 6598 CGNAT
        '127.0.0.0/8',     // Loopback
        '169.254.0.0/16',  // Link-local & cloud metadata
        '172.16.0.0/12',   // RFC 1918 private
        '192.0.0.0/24',    // IETF protocol assignments
        '192.0.2.0/24',    // TEST-NET-1
        '192.88.99.0/24',  // 6to4 relay anycast
        '192.168.0.0/16',  // RFC 1918 private
        '198.18.0.0/15',   // Benchmarking
        '198.51.100.0/24', // TEST-NET-2
        '203.0.113.0/24',  // TEST-NET-3
        '224.0.0.0/4',     // Multicast
        '240.0.0.0/4',     // Reserved & broadcast
    ];

    private const PROHIBITED_IPV6_CIDRS = [
        '::/128',        // Unspecified
        '::1/128',       // Loopback
        '100::/64',      // Discard-only
        '2001:db8::/32', // Documentation
        '2001:10::/28',  // ORCHID
        'fc00::/7',      // Unique Local Addresses (includes fd00:ec2::254 metadata)
        'fe80::/10',     // Link-local
        'ff00::/8',      // Multicast
    ];

    private const BLOCKED_CONTENT_TYPES = [
        'application/octet-stream',
        'application/pdf',
        'application/zip',
        'application/x-gzip',
        'image/',
        'video/',
        'audio/',
    ];

    private DnsResolverInterface $dnsResolver;

    /** @var array<int, array<string, mixed>> */
    private array $lastTransportTrace = [];

    public function __construct(?DnsResolverInterface $dnsResolver = null)
    {
        $this->dnsResolver = $dnsResolver ?? app(DnsResolverInterface::class);
    }

    /**
     * Validate URL syntax, scheme, port, hostname, and DNS A/AAAA records.
     *
     * @param  array<int, int>  $allowedPorts
     * @return array{url: string, scheme: string, host: string, port: int, ips: array<int, string>, pinned_ip: string, is_ip_literal: bool}
     */
    public function validateAndResolve(string $url, array $allowedPorts = self::DEFAULT_ALLOWED_PORTS): array
    {
        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F\s\\\\]/', $trimmed)) {
            throw new InvalidArgumentException('Invalid or malformed URL.');
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid URL format.');
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new InvalidArgumentException('URLs containing embedded credentials are not allowed.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException("Unsupported URL scheme [{$scheme}].");
        }

        $port = isset($parts['port']) ? (int) $parts['port'] : ($scheme === 'https' ? 443 : 80);
        if (! in_array($port, $allowedPorts, true)) {
            throw new InvalidArgumentException("Unsupported port [{$port}].");
        }

        $rawHost = strtolower(trim($parts['host']));
        $unbracketedHost = trim($rawHost, '[]');
        $host = rtrim($unbracketedHost, '.');

        if ($host === '' || str_contains($host, '%')) {
            throw new InvalidArgumentException('Invalid or encoded hostname.');
        }

        if (in_array($host, self::BLOCKED_HOSTS, true)) {
            throw new InvalidArgumentException('Blocked internal destination.');
        }

        foreach (self::BLOCKED_HOST_SUFFIXES as $suffix) {
            if (str_ends_with($host, $suffix)) {
                throw new InvalidArgumentException('Blocked internal hostname suffix.');
            }
        }

        $isIpLiteral = filter_var($host, FILTER_VALIDATE_IP) !== false;
        if ($isIpLiteral) {
            $this->assertPublicIp($host);

            return [
                'url' => $trimmed,
                'scheme' => $scheme,
                'host' => $host,
                'port' => $port,
                'ips' => [$host],
                'pinned_ip' => $host,
                'is_ip_literal' => true,
            ];
        }

        // Reject obfuscated IP representations (integer, hex, octal) and invalid hostnames
        if (! preg_match('/^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9]{1,59})$/i', $host)) {
            throw new InvalidArgumentException('Invalid or obfuscated hostname.');
        }

        $resolvedIps = $this->dnsResolver->resolve($host);
        if (empty($resolvedIps)) {
            throw new InvalidArgumentException('DNS resolution failed or returned no addresses.');
        }

        // Reject entire hostname if ANY resolved A or AAAA record is prohibited (mixed public + private)
        foreach ($resolvedIps as $ip) {
            $this->assertPublicIp($ip);
        }

        $pinnedIp = $this->selectPinnedIp($resolvedIps);

        return [
            'url' => $trimmed,
            'scheme' => $scheme,
            'host' => $host,
            'port' => $port,
            'ips' => $resolvedIps,
            'pinned_ip' => $pinnedIp,
            'is_ip_literal' => false,
        ];
    }

    public function assertSafeUrl(string $url, array $allowedPorts = self::DEFAULT_ALLOWED_PORTS): void
    {
        $this->validateAndResolve($url, $allowedPorts);
    }

    public function isSafeUrl(string $url, array $allowedPorts = self::DEFAULT_ALLOWED_PORTS): bool
    {
        try {
            $this->validateAndResolve($url, $allowedPorts);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    /**
     * Build cURL transport options that pin the validated IP and disable unsafe features.
     *
     * @return array<int, mixed>
     */
    public function buildPinnedCurlOptions(
        string $host,
        int $port,
        string $pinnedIp,
        int $connectTimeout = 5,
        int $timeout = 15,
        int $maxBytes = self::DEFAULT_MAX_BYTES,
    ): array {
        if (! extension_loaded('curl') || ! defined('CURLOPT_RESOLVE')) {
            throw new RuntimeException('Safe outbound HTTP requires the PHP cURL extension with CURLOPT_RESOLVE support.');
        }

        $resolveEntry = "{$host}:{$port}:{$pinnedIp}";

        return [
            CURLOPT_RESOLVE => [$resolveEntry],
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_CONNECTTIMEOUT => $connectTimeout,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_MAXFILESIZE => $maxBytes,
            CURLOPT_PROXY => '',
        ];
    }

    /**
     * Perform an SSRF-hardened, IP-pinned HTTP GET with manual redirect revalidation.
     *
     * @param  array<string, string>  $headers
     * @param  array<int, int>  $allowedPorts
     */
    public function safeHttpGet(
        string $url,
        array $headers = [],
        int $timeout = 15,
        int $maxRedirects = 3,
        int $maxBytes = self::DEFAULT_MAX_BYTES,
        array $allowedPorts = self::DEFAULT_ALLOWED_PORTS,
    ): Response {
        $currentUrl = $url;
        $this->lastTransportTrace = [];
        $connectTimeout = max(1, min(5, $timeout));

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $resolved = $this->validateAndResolve($currentUrl, $allowedPorts);

            $curlOptions = $this->buildPinnedCurlOptions(
                host: $resolved['host'],
                port: $resolved['port'],
                pinnedIp: $resolved['pinned_ip'],
                connectTimeout: $connectTimeout,
                timeout: $timeout,
                maxBytes: $maxBytes,
            );

            $this->lastTransportTrace[] = [
                'hop' => $hop,
                'url' => $resolved['url'],
                'host' => $resolved['host'],
                'port' => $resolved['port'],
                'pinned_ip' => $resolved['pinned_ip'],
                'curl' => $curlOptions,
            ];

            $response = Http::timeout($timeout)
                ->connectTimeout($connectTimeout)
                ->withHeaders(array_merge([
                    'User-Agent' => 'BNM-AiNewsroom/1.0 (+https://bangladeshnewsmedia.net)',
                ], $headers))
                ->withOptions([
                    'allow_redirects' => false,
                    'verify' => true,
                    'proxy' => '',
                    'curl' => $curlOptions,
                ])
                ->get($currentUrl);

            if (strlen($response->body()) > $maxBytes) {
                throw new RuntimeException('Outbound HTTP response exceeded maximum allowed size.');
            }

            if ($response->status() >= 300 && $response->status() < 400 && $response->header('Location')) {
                if ($hop >= $maxRedirects) {
                    throw new InvalidArgumentException('Too many redirects.');
                }

                $currentUrl = $this->resolveRedirectUrl($currentUrl, (string) $response->header('Location'));

                continue;
            }

            $contentType = strtolower((string) $response->header('Content-Type'));
            foreach (self::BLOCKED_CONTENT_TYPES as $blockedPrefix) {
                if ($contentType !== '' && str_starts_with($contentType, $blockedPrefix)) {
                    throw new RuntimeException("Blocked response content type [{$contentType}].");
                }
            }

            return $response;
        }

        throw new InvalidArgumentException('Too many redirects.');
    }

    /**
     * Expose transport pinning metadata for deterministic unit/feature testing.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getLastTransportTrace(): array
    {
        return $this->lastTransportTrace;
    }

    public function normalizeCanonicalUrl(string $url): string
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['host'])) {
            return trim($url);
        }

        $scheme = strtolower($parts['scheme'] ?? 'https');
        $host = strtolower($parts['host']);
        $path = isset($parts['path']) ? rtrim($parts['path'], '/') : '';
        $path = $path === '' ? '/' : $path;

        $query = '';
        if (! empty($parts['query'])) {
            parse_str($parts['query'], $params);
            foreach (array_keys($params) as $key) {
                if (str_starts_with(strtolower((string) $key), 'utm_') || in_array(strtolower((string) $key), ['fbclid', 'gclid', 'mc_cid', 'mc_eid'], true)) {
                    unset($params[$key]);
                }
            }
            if (! empty($params)) {
                ksort($params);
                $query = '?' . http_build_query($params);
            }
        }

        return "{$scheme}://{$host}{$path}{$query}";
    }

    private function assertPublicIp(string $ip): void
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            throw new InvalidArgumentException('Invalid IP address.');
        }

        if (strlen($packed) === 4) {
            foreach (self::PROHIBITED_IPV4_CIDRS as $cidr) {
                if ($this->ipInCidr($packed, $cidr)) {
                    throw new InvalidArgumentException('Blocked private or reserved IPv4 destination.');
                }
            }

            return;
        }

        if (strlen($packed) === 16) {
            // IPv4-mapped IPv6 (::ffff:0:0/96) or IPv4-compatible (::/96)
            $prefix12 = substr($packed, 0, 12);
            $isV4Mapped = $prefix12 === (str_repeat("\x00", 10) . "\xff\xff");
            $isV4Compat = $prefix12 === str_repeat("\x00", 12) && substr($packed, 12, 4) !== "\x00\x00\x00\x00" && substr($packed, 12, 4) !== "\x00\x00\x00\x01";

            if ($isV4Mapped || $isV4Compat) {
                $embeddedV4 = @inet_ntop(substr($packed, 12, 4));
                if ($embeddedV4 === false) {
                    throw new InvalidArgumentException('Invalid IPv4-mapped IPv6 address.');
                }
                $this->assertPublicIp($embeddedV4);

                return;
            }

            // NAT64 (64:ff9b::/96)
            if ($this->ipInCidr($packed, '64:ff9b::/96')) {
                $embeddedV4 = @inet_ntop(substr($packed, 12, 4));
                if ($embeddedV4 === false) {
                    throw new InvalidArgumentException('Invalid NAT64 IPv6 address.');
                }
                $this->assertPublicIp($embeddedV4);

                return;
            }

            // 6to4 (2002::/16) embeds IPv4 in bytes 2..5
            if ($this->ipInCidr($packed, '2002::/16')) {
                $embeddedV4 = @inet_ntop(substr($packed, 2, 4));
                if ($embeddedV4 === false) {
                    throw new InvalidArgumentException('Invalid 6to4 IPv6 address.');
                }
                $this->assertPublicIp($embeddedV4);

                return;
            }

            foreach (self::PROHIBITED_IPV6_CIDRS as $cidr) {
                if ($this->ipInCidr($packed, $cidr)) {
                    throw new InvalidArgumentException('Blocked private or reserved IPv6 destination.');
                }
            }

            return;
        }

        throw new InvalidArgumentException('Unsupported IP address format.');
    }

    private function ipInCidr(string $packedIp, string $cidr): bool
    {
        [$subnet, $prefixLen] = explode('/', $cidr, 2);
        $packedSubnet = @inet_pton($subnet);
        if ($packedSubnet === false || strlen($packedSubnet) !== strlen($packedIp)) {
            return false;
        }

        $prefixLen = (int) $prefixLen;
        $fullBytes = intdiv($prefixLen, 8);
        $remainingBits = $prefixLen % 8;

        if ($fullBytes > 0 && substr($packedIp, 0, $fullBytes) !== substr($packedSubnet, 0, $fullBytes)) {
            return false;
        }

        if ($remainingBits > 0) {
            $mask = (0xFF << (8 - $remainingBits)) & 0xFF;
            if ((ord($packedIp[$fullBytes]) & $mask) !== (ord($packedSubnet[$fullBytes]) & $mask)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, string>  $ips
     */
    private function selectPinnedIp(array $ips): string
    {
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                return $ip;
            }
        }

        return $ips[0];
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        $location = trim($location);
        if (str_starts_with($location, '//')) {
            $baseScheme = parse_url($baseUrl, PHP_URL_SCHEME) ?: 'https';

            return "{$baseScheme}:{$location}";
        }

        if (preg_match('/^[a-z][a-z0-9+.-]*:/i', $location)) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';
        $port = isset($base['port']) ? ':' . $base['port'] : '';

        return "{$scheme}://{$host}{$port}/" . ltrim($location, '/');
    }
}
