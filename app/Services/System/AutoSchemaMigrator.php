<?php

namespace App\Services\System;

use App\Models\StaticPage;
use Database\Seeders\StaticPageSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class AutoSchemaMigrator
{
    public function ensureUpToDate(bool $force = false): void
    {
        $files = glob(database_path('migrations/*.php')) ?: [];
        sort($files);
        $currentHash = md5(implode('|', array_map('basename', $files)));
        $stampFile = storage_path('framework/bnm_schema.hash');

        $stampMatches = is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $currentHash;
        $schemaReady = Schema::hasTable('static_pages')
            && Schema::hasTable('breaking_tickers')
            && Schema::hasTable('article_comments')
            && Schema::hasColumn('articles', 'deleted_at')
            && Schema::hasTable('video_reels')
            && Schema::hasTable('redirects')
            && Schema::hasTable('polls')
            && Schema::hasTable('live_blogs')
            && Schema::hasTable('topics')
            && Schema::hasColumn('articles', 'include_news_schema');

        if (! $force && $stampMatches && $schemaReady) {
            return;
        }

        $lockFile = storage_path('framework/bnm_migrate.lock');
        $handle = @fopen($lockFile, 'c');
        if ($handle === false) {
            return;
        }

        if (! @flock($handle, LOCK_EX | LOCK_NB)) {
            @fclose($handle);

            return;
        }

        try {
            $stampMatches = is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $currentHash;
            $schemaReady = Schema::hasTable('static_pages')
                && Schema::hasTable('breaking_tickers')
                && Schema::hasTable('article_comments')
                && Schema::hasColumn('articles', 'deleted_at')
                && Schema::hasTable('video_reels')
                && Schema::hasTable('redirects')
                && Schema::hasTable('polls')
                && Schema::hasTable('live_blogs')
                && Schema::hasTable('topics')
                && Schema::hasColumn('articles', 'include_news_schema');

            // Re-check inside lock
            if (! $force && $stampMatches && $schemaReady) {
                return;
            }

            Artisan::call('migrate', ['--force' => true]);

            if (Schema::hasTable('static_pages') && StaticPage::count() === 0) {
                Artisan::call('db:seed', ['--class' => StaticPageSeeder::class, '--force' => true]);
            }

            @file_put_contents($stampFile, $currentHash);
        } catch (\Throwable $e) {
            Log::warning('AutoSchemaMigrator failed: ' . $e->getMessage());
        } finally {
            @flock($handle, LOCK_UN);
            @fclose($handle);
        }
    }
}
