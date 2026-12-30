<?php

namespace App\Console\Commands;

use App\Models\AiNewsSource;
use App\Services\AiNewsroom\FreeNewsPresetService;
use App\Services\AiNewsroom\SourceMonitorService;
use Illuminate\Console\Command;

class SetupFreeNewsFeedsCommand extends Command
{
    protected $signature = 'ai-newsroom:setup-free-feeds {--scan : Immediately scan enabled feeds synchronously}';

    protected $description = 'Install free English and Bangla news API/RSS presets for automatic news updates';

    public function handle(FreeNewsPresetService $presets, SourceMonitorService $monitor): int
    {
        $result = $presets->installPresets();
        $this->info("Free news presets installed: {$result['created']} created, {$result['existing']} already existed.");

        if ($this->option('scan')) {
            $sources = AiNewsSource::where('is_enabled', true)
                ->where('publishing_mode', '!=', 'disabled')
                ->get();

            foreach ($sources as $source) {
                $scan = $monitor->scanSource($source, dispatchInline: true);
                $this->line("- {$source->name}: {$scan->status} (found: {$scan->items_found}, new: {$scan->new_items})");
            }
        }

        return self::SUCCESS;
    }
}
