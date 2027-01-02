<?php

namespace App\Services\AiNewsroom;

use App\Jobs\ProcessSourceArticleJob;
use App\Models\AiNewsSetting;
use App\Models\AiNewsSource;
use App\Models\AiNewsSourceArticle;
use App\Models\AiNewsSourceScan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class SourceMonitorService
{
    public function __construct(
        private readonly UrlSecurityValidator $urlValidator,
        private readonly FeedParserService $feedParser,
        private readonly DuplicateDetectionService $duplicateDetector,
        private readonly AdminNotificationService $notifier,
        private readonly ?SportsNewsFilter $sportsFilter = null,
    ) {}

    public function scanSource(AiNewsSource $source, bool $dispatchInline = false): AiNewsSourceScan
    {
        if (! AiNewsSetting::isEnabled()) {
            return AiNewsSourceScan::create([
                'source_id' => $source->id,
                'status' => 'paused',
                'items_found' => 0,
                'new_items' => 0,
                'duplicates_skipped' => 0,
                'error_message' => 'AI Newsroom master switch is turned OFF.',
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        }

        $lock = Cache::lock("ai_newsroom:scan:{$source->id}", 300);

        if (! $lock->get()) {
            return AiNewsSourceScan::create([
                'source_id' => $source->id,
                'status' => 'skipped_lock',
                'started_at' => now(),
                'finished_at' => now(),
            ]);
        }

        $startedAt = microtime(true);
        $scan = AiNewsSourceScan::create([
            'source_id' => $source->id,
            'status' => 'running',
            'started_at' => now(),
        ]);

        try {
            $targetUrl = $source->source_type === 'news_api'
                ? ($source->api_endpoint ?: $source->feed_url)
                : ($source->feed_url ?: $source->website_url);

            if (blank($targetUrl)) {
                throw new \RuntimeException('No feed or API URL configured for source.');
            }

            ['url' => $requestUrl, 'headers' => $headers] = $this->prepareRequest($source, $targetUrl);

            $response = $this->urlValidator->safeHttpGet($requestUrl, $headers, 15);
            if (! $response->successful()) {
                throw new \RuntimeException('HTTP ' . $response->status() . ' returned by source.');
            }

            $items = $this->feedParser->parse($response->body(), $source->source_type);
            $newCount = 0;
            $dupCount = 0;
            $hourlyLimit = max(1, (int) ($source->rate_limit_per_hour ?: 20));
            $recentIngested = AiNewsSourceArticle::where('source_id', $source->id)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            $sportsOnly = AiNewsSetting::isSportsOnly();
            $sportsFilter = $this->sportsFilter ?? app(SportsNewsFilter::class);

            foreach ($items as $item) {
                if ($sportsOnly && ! $sportsFilter->isSports($item, $source)) {
                    continue;
                }

                $dup = $this->duplicateDetector->evaluate($source->id, $item);
                if ($dup['is_duplicate']) {
                    $dupCount++;

                    continue;
                }

                if ($recentIngested + $newCount >= $hourlyLimit) {
                    break;
                }

                $sourceArticle = AiNewsSourceArticle::create([
                    'source_id' => $source->id,
                    'ai_news_event_id' => $dup['event']?->id,
                    'external_id' => $item['external_id'],
                    'source_url' => $item['source_url'],
                    'canonical_url' => $item['canonical_url'],
                    'canonical_url_hash' => $item['canonical_url_hash'],
                    'original_headline' => $item['original_headline'],
                    'headline_hash' => $item['headline_hash'],
                    'content_fingerprint' => $item['content_fingerprint'],
                    'permitted_excerpt' => $item['permitted_excerpt'],
                    'metadata' => $item['metadata'],
                    'source_published_at' => $item['source_published_at'],
                    'permission_snapshot' => $source->permission_status,
                    'status' => 'queued',
                ]);

                $newCount++;

                if ($dispatchInline) {
                    ProcessSourceArticleJob::dispatchSync($sourceArticle->id);
                } else {
                    ProcessSourceArticleJob::dispatch($sourceArticle->id);
                }
            }

            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $source->update([
                'last_scanned_at' => now(),
                'last_successful_scan_at' => now(),
                'consecutive_failures' => 0,
                'last_error' => null,
            ]);

            $scan->update([
                'status' => 'completed',
                'items_found' => count($items),
                'new_items' => $newCount,
                'duplicates_skipped' => $dupCount,
                'duration_ms' => $durationMs,
                'finished_at' => now(),
            ]);
        } catch (\Throwable $e) {
            $durationMs = (int) round((microtime(true) - $startedAt) * 1000);
            $failures = $source->consecutive_failures + 1;
            $safeError = $this->redactSecret($e->getMessage(), $source->api_key);

            $source->update([
                'last_scanned_at' => now(),
                'consecutive_failures' => $failures,
                'last_error' => Str::limit($safeError, 500),
            ]);

            $scan->update([
                'status' => 'failed',
                'duration_ms' => $durationMs,
                'error_message' => Str::limit($safeError, 500),
                'finished_at' => now(),
            ]);

            if ($failures >= 3) {
                $this->notifier->notifyAdmins(
                    "Repeated Source Failure: {$source->name}",
                    "Failed {$failures} consecutive scans. Last error: {$safeError}",
                    'danger'
                );
            }
        } finally {
            $lock->release();
        }

        return $scan;
    }

    /**
     * Prepare URL and headers for free/licensed news APIs (query-param or header auth).
     *
     * @return array{url: string, headers: array<string, string>}
     */
    protected function prepareRequest(AiNewsSource $source, string $targetUrl): array
    {
        $headers = [];
        $apiKey = trim((string) ($source->api_key ?? ''));

        if ($apiKey === '') {
            return ['url' => $targetUrl, 'headers' => $headers];
        }

        if (str_contains($targetUrl, '{API_KEY}')) {
            return [
                'url' => str_replace('{API_KEY}', urlencode($apiKey), $targetUrl),
                'headers' => $headers,
            ];
        }

        $host = strtolower((string) parse_url($targetUrl, PHP_URL_HOST));

        if (str_ends_with($host, 'newsdata.io') || str_ends_with($host, 'gnews.io')) {
            return [
                'url' => $this->appendQueryParam($targetUrl, 'apikey', $apiKey),
                'headers' => $headers,
            ];
        }

        if (str_ends_with($host, 'mediastack.com')) {
            return [
                'url' => $this->appendQueryParam($targetUrl, 'access_key', $apiKey),
                'headers' => $headers,
            ];
        }

        if (str_ends_with($host, 'thenewsapi.com')) {
            return [
                'url' => $this->appendQueryParam($targetUrl, 'api_token', $apiKey),
                'headers' => $headers,
            ];
        }

        if (str_ends_with($host, 'newsapi.org')) {
            $headers['X-Api-Key'] = $apiKey;

            return ['url' => $targetUrl, 'headers' => $headers];
        }

        if (str_ends_with($host, 'worldnewsapi.com')) {
            $headers['x-api-key'] = $apiKey;

            return ['url' => $targetUrl, 'headers' => $headers];
        }

        $headers['Authorization'] = 'Bearer ' . $apiKey;

        return ['url' => $targetUrl, 'headers' => $headers];
    }

    protected function appendQueryParam(string $url, string $key, string $value): string
    {
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . urlencode($key) . '=' . urlencode($value);
    }

    protected function redactSecret(string $message, ?string $secret): string
    {
        if (blank($secret)) {
            return $message;
        }

        return str_replace([$secret, urlencode($secret)], '[REDACTED]', $message);
    }
}
