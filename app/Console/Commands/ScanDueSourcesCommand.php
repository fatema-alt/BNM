<?php

namespace App\Console\Commands;

use App\Jobs\ScanNewsSourceJob;
use App\Models\AiNewsSource;
use App\Services\AiNewsroom\SourceMonitorService;
use Illuminate\Console\Command;

class ScanDueSourcesCommand extends Command
{
    protected $signature = 'ai-newsroom:scan-sources {--sync : Run scans synchronously in this process}';

    protected $description = 'Scan all enabled AI Newsroom sources that are due according to their configured interval';

    public function handle(SourceMonitorService $monitor): int
    {
        $sources = AiNewsSource::where('is_enabled', true)
            ->where('publishing_mode', '!=', 'disabled')
            ->get();

        $dispatched = 0;
        foreach ($sources as $source) {
            if (! $source->isDueForScan()) {
                continue;
            }

            if ($this->option('sync')) {
                $monitor->scanSource($source, dispatchInline: true);
            } else {
                ScanNewsSourceJob::dispatch($source->id);
            }

            $dispatched++;
        }

        $this->info("Processed {$dispatched} due source(s).");

        return self::SUCCESS;
    }
}
