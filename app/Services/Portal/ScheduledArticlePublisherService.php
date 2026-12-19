<?php

namespace App\Services\Portal;

use App\Jobs\DistributePublishedArticleJob;
use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Support\AuditLogger;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ScheduledArticlePublisherService
{
    /**
     * Publish all due scheduled articles atomically and idempotently.
     *
     * @return array{processed: int, published: int, failed: int, article_ids: array<int, int>}
     */
    public function publishDueArticles(?CarbonInterface $now = null): array
    {
        $now ??= now();

        $candidateIds = Article::query()
            ->where('status', 'scheduled')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', $now)
            ->whereNull('deleted_at')
            ->orderBy('published_at')
            ->pluck('id');

        $publishedIds = [];
        $failed = 0;

        foreach ($candidateIds as $articleId) {
            try {
                $didPublish = $this->publishSingle((int) $articleId, $now);
                if ($didPublish) {
                    $publishedIds[] = (int) $articleId;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Scheduled article publish failed', [
                    'article_id' => $articleId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'processed' => $candidateIds->count(),
            'published' => count($publishedIds),
            'failed' => $failed,
            'article_ids' => $publishedIds,
        ];
    }

    public function publishSingle(int $articleId, ?CarbonInterface $now = null): bool
    {
        $now ??= now();

        return DB::transaction(function () use ($articleId, $now): bool {
            $affected = Article::query()
                ->whereKey($articleId)
                ->where('status', 'scheduled')
                ->whereNull('deleted_at')
                ->whereNotNull('published_at')
                ->where('published_at', '<=', $now)
                ->update([
                    'status' => 'published',
                    'updated_at' => $now,
                ]);

            if ($affected !== 1) {
                return false;
            }

            $article = Article::find($articleId);
            if (! $article) {
                return false;
            }

            AuditLogger::log('article_scheduled_published', Article::class, $article->id, [
                'short_code' => $article->short_code,
                'locale' => $article->locale,
                'scheduled_for' => $article->published_at?->toIso8601String(),
            ]);

            $this->invalidateCaches($article);

            DB::afterCommit(function () use ($article): void {
                if (
                    AiNewsSetting::getValue('onesignal_enabled', '0') === '1'
                    || AiNewsSetting::getValue('fb_auto_share_enabled', '0') === '1'
                ) {
                    DistributePublishedArticleJob::dispatch($article->id);
                }
            });

            return true;
        });
    }

    protected function invalidateCaches(Article $article): void
    {
        PortalCacheService::invalidateArticleCaches($article);
    }
}
