<?php

namespace App\Jobs;

use App\Models\SocialPost;
use App\Services\Portal\SocialDispatchService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;

class DispatchSocialPostJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly int $socialPostId
    ) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping("dispatch-social-post-{$this->socialPostId}")];
    }

    public function handle(SocialDispatchService $dispatcher): void
    {
        // Atomic claim prevents concurrent workers from publishing the same post twice
        $claimed = SocialPost::query()
            ->whereKey($this->socialPostId)
            ->whereIn('status', ['approved', 'scheduled', 'pending'])
            ->whereColumn('attempts', '<', 'max_attempts')
            ->update(['status' => 'publishing']);

        if ($claimed !== 1) {
            return;
        }

        $post = SocialPost::find($this->socialPostId);
        if (! $post) {
            return;
        }

        $dispatcher->dispatch($post);
    }
}
