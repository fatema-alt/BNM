<?php

namespace App\Console\Commands;

use App\Jobs\DispatchSocialPostJob;
use App\Models\SocialPost;
use Illuminate\Console\Command;

class DispatchScheduledSocialPostsCommand extends Command
{
    protected $signature = 'social:dispatch-scheduled';

    protected $description = 'Dispatch approved and due scheduled social media posts';

    public function handle(): int
    {
        $duePosts = SocialPost::query()
            ->whereIn('status', ['approved', 'scheduled'])
            ->where(function ($q) {
                $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
            })
            ->whereColumn('attempts', '<', 'max_attempts')
            ->orderBy('scheduled_at')
            ->pluck('id');

        foreach ($duePosts as $postId) {
            DispatchSocialPostJob::dispatch((int) $postId);
        }

        $this->info("Dispatched {$duePosts->count()} due social post(s).");

        return self::SUCCESS;
    }
}
