<?php

namespace App\Services\Portal;

use App\Jobs\SendNewsletterDeliveryJob;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\DB;

class NewsletterCampaignDispatchService
{
    public function dispatchCampaign(NewsletterCampaign $campaign): bool
    {
        if (! $campaign->isApprovedForDispatch()) {
            return false;
        }

        $claimed = NewsletterCampaign::query()
            ->whereKey($campaign->id)
            ->whereIn('status', ['approved', 'scheduled'])
            ->whereNotNull('approved_by')
            ->update(['status' => 'sending']);

        if ($claimed !== 1) {
            return false;
        }

        $campaign->refresh();

        $subscribers = NewsletterSubscriber::query()
            ->where('status', 'active')
            ->where('locale', $campaign->locale)
            ->get()
            ->filter(function (NewsletterSubscriber $sub) use ($campaign): bool {
                $prefs = $sub->preferences ?? [];
                $freqs = $prefs['frequencies'] ?? ['daily', 'weekly', 'breaking'];

                if ($campaign->type === 'daily_digest' && is_array($freqs) && ! empty($freqs) && ! in_array('daily', $freqs, true)) {
                    return false;
                }
                if ($campaign->type === 'weekly_digest' && is_array($freqs) && ! empty($freqs) && ! in_array('weekly', $freqs, true)) {
                    return false;
                }
                if ($campaign->type === 'breaking_alert' && is_array($freqs) && ! empty($freqs) && ! in_array('breaking', $freqs, true)) {
                    return false;
                }

                return true;
            });

        $queuedCount = 0;

        foreach ($subscribers as $subscriber) {
            $delivery = DB::transaction(function () use ($campaign, $subscriber, &$queuedCount): ?NewsletterDelivery {
                $existing = NewsletterDelivery::where('campaign_id', $campaign->id)
                    ->where('subscriber_id', $subscriber->id)
                    ->first();

                if ($existing) {
                    return null;
                }

                $queuedCount++;

                return NewsletterDelivery::create([
                    'campaign_id' => $campaign->id,
                    'subscriber_id' => $subscriber->id,
                    'status' => 'queued',
                    'provider' => config('mail.default', 'log'),
                    'idempotency_key' => hash('sha256', "campaign:{$campaign->id}:subscriber:{$subscriber->id}"),
                ]);
            });

            if ($delivery) {
                SendNewsletterDeliveryJob::dispatch($delivery->id);
            }
        }

        $campaign->update([
            'status' => 'sent',
            'sent_at' => now(),
            'total_recipients' => $subscribers->count(),
            'queued_count' => $campaign->queued_count + $queuedCount,
        ]);

        return true;
    }
}
