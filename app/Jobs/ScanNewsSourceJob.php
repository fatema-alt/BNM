<?php

namespace App\Jobs;

use App\Models\AiNewsSource;
use App\Services\AiNewsroom\SourceMonitorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ScanNewsSourceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [15, 60, 180];

    public function __construct(
        public readonly int $sourceId
    ) {
        $this->onQueue('ai-newsroom');
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping("scan-source-{$this->sourceId}")];
    }

    public function handle(SourceMonitorService $monitor): void
    {
        $source = AiNewsSource::find($this->sourceId);
        if (! $source || ! $source->is_enabled) {
            return;
        }

        $monitor->scanSource($source);
    }
}
