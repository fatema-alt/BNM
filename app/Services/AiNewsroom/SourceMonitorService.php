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

            $headers = [];
            if (filled($source->api_key)) {
                $headers['Authorization'] = 'Bearer ' . $source->api_key;
            }

            $response = $this->urlValidator->safeHttpGet($targetUrl, $headers, 15);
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

            foreach ($items as $item) {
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

            $source->update([
                'last_scanned_at' => now(),
                'consecutive_failures' => $failures,
                'last_error' => Str::limit($e->getMessage(), 500),
            ]);

            $scan->update([
                'status' => 'failed',
                'duration_ms' => $durationMs,
                'error_message' => Str::limit($e->getMessage(), 500),
                'finished_at' => now(),
            ]);

            if ($failures >= 3) {
                $this->notifier->notifyAdmins(
                    "Repeated Source Failure: {$source->name}",
                    "Failed {$failures} consecutive scans. Last error: {$e->getMessage()}",
                    'danger'
                );
            }
        } finally {
            $lock->release();
        }

        return $scan;
    }
}
