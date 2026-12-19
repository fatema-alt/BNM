<?php

namespace App\Services\Portal;

use App\Services\AiNewsroom\UrlSecurityValidator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class VideoMetadataFetcher
{
    public function __construct(
        private readonly ?UrlSecurityValidator $urlValidator = null,
    ) {}
    /**
     * Detect platform and fetch title + thumbnail from a YouTube, Facebook, or TikTok URL.
     *
     * @return array{platform: string, title: ?string, thumbnail_url: ?string}
     */
    public function fetch(string $url): array
    {
        $url = trim($url);
        $platform = $this->detectPlatform($url);
        $title = null;
        $thumbnail = null;

        if ($platform === 'youtube') {
            if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
                $thumbnail = "https://i.ytimg.com/vi/{$m[1]}/hqdefault.jpg";
            }

            try {
                $res = Http::timeout(6)->get('https://www.youtube.com/oembed', [
                    'url' => $url,
                    'format' => 'json',
                ]);
                if ($res->successful()) {
                    $title = $res->json('title') ?: $title;
                    $thumbnail = $res->json('thumbnail_url') ?: $thumbnail;
                }
            } catch (\Throwable) {
                // Fall back to parsed ID thumbnail.
            }

            return ['platform' => $platform, 'title' => $title, 'thumbnail_url' => $thumbnail];
        }

        if ($platform === 'tiktok') {
            try {
                $res = Http::timeout(6)->get('https://www.tiktok.com/oembed', ['url' => $url]);
                if ($res->successful()) {
                    $title = $res->json('title');
                    $thumbnail = $res->json('thumbnail_url');
                }
            } catch (\Throwable) {
                // Ignore network errors.
            }

            return ['platform' => $platform, 'title' => $title, 'thumbnail_url' => $thumbnail];
        }

        // Facebook or other supported video URL: try OpenGraph meta tags safely via SSRF-hardened client
        if (filter_var($url, FILTER_VALIDATE_URL) && Str::startsWith($url, ['https://', 'http://'])) {
            try {
                $validator = $this->urlValidator ?? app(UrlSecurityValidator::class);
                $res = $validator->safeHttpGet($url, ['User-Agent' => 'BNM-Portal/1.0'], 6, 2, 1_048_576);
                if ($res->successful()) {
                    $html = $res->body();
                    if (preg_match('/<meta[^>]+property=["\']og:title["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
                        $title = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                    }
                    if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)) {
                        $thumbnail = html_entity_decode($m[1], ENT_QUOTES, 'UTF-8');
                    }
                }
            } catch (\Throwable) {
                // Ignore network errors.
            }
        }

        return ['platform' => $platform, 'title' => $title, 'thumbnail_url' => $thumbnail];
    }

    public function detectPlatform(string $url): string
    {
        $lower = Str::lower($url);
        if (Str::contains($lower, ['youtube.com', 'youtu.be'])) {
            return 'youtube';
        }
        if (Str::contains($lower, ['tiktok.com'])) {
            return 'tiktok';
        }

        return 'facebook';
    }
}
