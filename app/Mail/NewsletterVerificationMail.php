<?php

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NewsletterVerificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly NewsletterSubscriber $subscriber,
        public readonly string $verificationUrl,
    ) {}

    public function envelope(): Envelope
    {
        $subject = $this->subscriber->locale === 'en'
            ? 'Confirm your Bangladesh News Media newsletter subscription'
            : 'বাংলাদেশ নিউজ মিডিয়া নিউজলেটার সাবস্ক্রিপশন নিশ্চিত করুন';

        return new Envelope(subject: $subject);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.newsletter-verification',
            text: 'emails.newsletter-verification-text',
            with: [
                'locale' => $this->subscriber->locale === 'en' ? 'en' : 'bn',
                'verificationUrl' => $this->verificationUrl,
            ],
        );
    }
}
