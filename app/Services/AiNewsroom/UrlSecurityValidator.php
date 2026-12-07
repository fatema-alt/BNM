<?php

namespace App\Services\AiNewsroom;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class UrlSecurityValidator
{
    private const BLOCKED_HOSTS = [
        'localhost',
        '127.0.0.1',
        '::1',
        '0.0.0.0',
        '169.254.169.254',
        'metadata.google.internal',
    ];

    public function assertSafeUrl(string $url): void
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            throw new InvalidArgumentException('Invalid URL format.');
        }

        $scheme = strtolower($parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw new InvalidArgumentException("Unsupported URL scheme [{$scheme}].");
        }

        $host = strtolower($parts['host']);
        if (in_array($host, self::BLOCKED_HOSTS, true) || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new InvalidArgumentException("Blocked internal host [{$host}].");
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $this->assertPublicIp($host);

            return;
        }

        $resolved = @gethostbynamel($host);
        if (is_array($resolved)) {
            foreach ($resolved as $ip) {
                $this->assertPublicIp($ip);
            }
        }
    }

    public function isSafeUrl(string $url): bool
    {
        try {
            $this->assertSafeUrl($url);

            return true;
        } catch (InvalidArgumentException) {
            return false;
        }
    }

    public function safeHttpGet(string $url, array $headers = [], int $timeout = 15, int $maxRedirects = 3): Response
    {
        $currentUrl = $url;

        for ($hop = 0; $hop <= $maxRedirects; $hop++) {
            $this->assertSafeUrl($currentUrl);

            $response = Http::timeout($timeout)
                ->withHeaders(array_merge([
                    'User-Agent' => 'BNM-AiNewsroom/1.0 (+https://bangladeshnewsmedia.net)',
                ], $headers))
                ->withOptions(['allow_redirects' => false])
                ->get($currentUrl);

            if ($response->status() >= 300 && $response->status() < 400 && $response->header('Location')) {
                $currentUrl = $this->resolveRedirectUrl($currentUrl, $response->header('Location'));

                continue;
            }

            return $response;
        }

        throw new InvalidArgumentException('Too many redirects.');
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
        $isPublic = filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );

        if ($isPublic === false) {
            throw new InvalidArgumentException("Blocked private or reserved IP [{$ip}].");
        }
    }

    private function resolveRedirectUrl(string $baseUrl, string $location): string
    {
        if (str_starts_with($location, 'http://') || str_starts_with($location, 'https://')) {
            return $location;
        }

        $base = parse_url($baseUrl);
        $scheme = $base['scheme'] ?? 'https';
        $host = $base['host'] ?? '';

        return "{$scheme}://{$host}/" . ltrim($location, '/');
    }
}
