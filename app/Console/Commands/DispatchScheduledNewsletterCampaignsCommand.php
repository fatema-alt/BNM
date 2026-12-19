<?php

namespace App\Console\Commands;

use App\Models\NewsletterCampaign;
use App\Services\Portal\NewsletterCampaignDispatchService;
use Illuminate\Console\Command;

class DispatchScheduledNewsletterCampaignsCommand extends Command
{
    protected $signature = 'newsletter:dispatch-campaigns';

    protected $description = 'Dispatch approved and due scheduled newsletter campaigns';

    public function handle(NewsletterCampaignDispatchService $dispatcher): int
    {
        $campaigns = NewsletterCampaign::query()
            ->where('status', 'scheduled')
            ->whereNotNull('approved_by')
            ->where(function ($q) {
                $q->whereNull('scheduled_at')->orWhere('scheduled_at', '<=', now());
            })
            ->orderBy('scheduled_at')
            ->get();

        $dispatched = 0;
        foreach ($campaigns as $campaign) {
            if ($dispatcher->dispatchCampaign($campaign)) {
                $dispatched++;
            }
        }

        $this->info("Dispatched {$dispatched} newsletter campaign(s).");

        return self::SUCCESS;
    }
}
