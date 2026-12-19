<?php

namespace App\Jobs;

use App\Models\Article;
use App\Services\Distribution\FacebookAutoShareService;
use App\Services\Distribution\OneSignalService;
use App\Services\Portal\SocialPostCreatorService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class DistributePublishedArticleJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public int $timeout = 30;

    public function __construct(
        public readonly int $articleId
    ) {}

    public function handle(
        OneSignalService $oneSignal,
        FacebookAutoShareService $facebook,
        SocialPostCreatorService $socialCreator,
    ): void {
        $article = Article::with('category')->published()->find($this->articleId);
        if (! $article) {
            return;
        }

        $oneSignal->sendArticleNotification($article);
        $facebook->shareArticle($article);
        $socialCreator->createForArticle($article, 'facebook');
    }
}
