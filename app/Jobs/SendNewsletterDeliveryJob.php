<?php

namespace App\Jobs;

use App\Mail\NewsletterCampaignMail;
use App\Models\Article;
use App\Models\NewsletterDelivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendNewsletterDeliveryJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly int $deliveryId
    ) {}

    /**
     * @return array<int, object>
     */
    public function middleware(): array
    {
        return [new WithoutOverlapping("newsletter-delivery-{$this->deliveryId}")];
    }

    public function handle(): void
    {
        // Atomically claim only queued or explicitly retried failed deliveries (never uncertain/sent/delivered)
        $claimed = NewsletterDelivery::query()
            ->whereKey($this->deliveryId)
            ->whereIn('status', ['queued', 'failed'])
            ->update(['status' => 'sending']);

        if ($claimed !== 1) {
            return;
        }

        $delivery = NewsletterDelivery::with(['campaign', 'subscriber'])->find($this->deliveryId);
        if (! $delivery || ! $delivery->campaign || ! $delivery->subscriber) {
            return;
        }

        if (! $delivery->campaign->isApprovedForDispatch() && ! in_array($delivery->campaign->status, ['sending', 'sent'], true)) {
            $delivery->update(['status' => 'queued']);

            return;
        }

        if (! $delivery->subscriber->isEmailable()) {
            $delivery->update([
                'status' => 'failed',
                'error_message' => 'Subscriber is not active.',
                'failed_at' => now(),
            ]);

            return;
        }

        $articleIds = (array) ($delivery->campaign->article_ids ?? []);
        $articles = Article::with('category')
            ->published()
            ->whereIn('id', $articleIds)
            ->get();

        $delivery->increment('attempts');

        try {
            $sentMessage = Mail::to($delivery->subscriber->email)
                ->send(new NewsletterCampaignMail($delivery->campaign, $delivery->subscriber, $articles));

            // Store RFC 5322 Message-ID separately; never treat SMTP Message-ID as an ESP delivery lookup ID
            $rfcMessageId = $sentMessage?->getMessageId();
            $providerHeader = $sentMessage?->getOriginalMessage()?->getHeaders()?->get('X-Provider-Message-Id')?->getBodyAsString();

            $delivery->update([
                'status' => 'sent',
                'rfc_message_id' => $rfcMessageId ? Str::limit((string) $rfcMessageId, 180, '') : $delivery->rfc_message_id,
                'provider_message_id' => filled($providerHeader) ? Str::limit((string) $providerHeader, 180, '') : $delivery->provider_message_id,
                'sent_at' => now(),
                'error_message' => null,
            ]);

            $delivery->campaign->increment('sent_count');
        } catch (TransportExceptionInterface $e) {
            // Transport/network timeout after provider may have accepted the message -> uncertain (never blindly resend)
            $delivery->update([
                'status' => 'uncertain',
                'error_message' => 'Transport error/timeout; delivery outcome uncertain: ' . Str::limit($e->getMessage(), 180),
            ]);
        } catch (\Throwable $e) {
            $delivery->update([
                'status' => 'failed',
                'failed_at' => now(),
                'error_message' => Str::limit($e->getMessage(), 250),
            ]);

            $delivery->campaign->increment('failed_count');
        }
    }
}
