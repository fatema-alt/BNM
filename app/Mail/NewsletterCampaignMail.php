<?php

namespace App\Mail;

use App\Models\Article;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterSubscriber;
use App\Services\Portal\NewsletterSubscriptionService;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Headers;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;

class NewsletterCampaignMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $unsubscribeUrl;

    public string $preferencesUrl;

    public function __construct(
        public readonly NewsletterCampaign $campaign,
        public readonly NewsletterSubscriber $subscriber,
        /** @var Collection<int, Article> */
        public readonly Collection $articles,
    ) {
        $service = app(NewsletterSubscriptionService::class);
        $this->unsubscribeUrl = $service->unsubscribeUrl($subscriber);
        $this->preferencesUrl = $service->preferencesUrl($subscriber);
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->campaign->subject,
        );
    }

    public function headers(): Headers
    {
        return new Headers(
            text: [
                'List-Unsubscribe' => "<{$this->unsubscribeUrl}>",
                'List-Unsubscribe-Post' => 'List-Unsubscribe=One-Click',
            ],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-campaign',
            text: 'emails.newsletter-campaign-text',
            with: [
                'campaign' => $this->campaign,
                'locale' => $this->campaign->locale === 'en' ? 'en' : 'bn',
                'articles' => $this->articles,
                'unsubscribeUrl' => $this->unsubscribeUrl,
                'preferencesUrl' => $this->preferencesUrl,
            ],
        );
    }
}
