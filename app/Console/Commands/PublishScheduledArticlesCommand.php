<?php

namespace App\Console\Commands;

use App\Services\Portal\ScheduledArticlePublisherService;
use Illuminate\Console\Command;

class PublishScheduledArticlesCommand extends Command
{
    protected $signature = 'articles:publish-scheduled';

    protected $description = 'Publish all scheduled articles whose published_at timestamp is due';

    public function handle(ScheduledArticlePublisherService $publisher): int
    {
        $result = $publisher->publishDueArticles();

        $this->info("Processed {$result['processed']} due article(s): {$result['published']} published, {$result['failed']} failed.");

        return $result['failed'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
