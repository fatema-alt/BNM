<?php

namespace App\Jobs;

use App\Models\AiNewsSourceArticle;
use App\Services\AiNewsroom\AutonomousPipelineService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class ProcessSourceArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 120;

    /** @var array<int, int> */
    public array $backoff = [30, 120, 300];

    public function __construct(
        public readonly int $sourceArticleId
    ) {
        $this->onQueue('ai-newsroom');
    }

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping("process-article-{$this->sourceArticleId}")];
    }

    public function handle(AutonomousPipelineService $pipeline): void
    {
        $sourceArticle = AiNewsSourceArticle::with(['source', 'event'])->find($this->sourceArticleId);
        if (! $sourceArticle) {
            return;
        }

        $pipeline->process($sourceArticle);
    }
}
