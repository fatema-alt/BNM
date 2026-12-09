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

        if (! $force && is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $currentHash) {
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
            // Re-check inside lock
            if (! $force && is_file($stampFile) && trim((string) @file_get_contents($stampFile)) === $currentHash) {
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
