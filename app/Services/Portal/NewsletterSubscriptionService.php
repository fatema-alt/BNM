<?php

namespace App\Services\Portal;

use App\Mail\NewsletterVerificationMail;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

class NewsletterSubscriptionService
{
    public function subscribe(string $rawEmail, string $locale = 'bn', ?string $ipAddress = null): void
    {
        $email = mb_strtolower(trim($rawEmail));
        $locale = $locale === 'en' ? 'en' : 'bn';
        $ipHash = $ipAddress ? hash('sha256', $ipAddress . '|' . config('app.key')) : null;

        $subscriber = NewsletterSubscriber::where('email', $email)->first();

        // Never email bounced/suppressed or already-active subscribers unnecessarily
        if ($subscriber && in_array($subscriber->status, ['bounced', 'suppressed', 'active'], true)) {
            return;
        }

        $rawToken = Str::random(48);
        $tokenHash = hash('sha256', $rawToken);
        $expiresAt = now()->addHours(24);

        if (! $subscriber) {
            $subscriber = NewsletterSubscriber::create([
                'email' => $email,
                'locale' => $locale,
                'status' => 'pending',
                'source' => 'portal_form',
                'verification_token_hash' => $tokenHash,
                'verification_expires_at' => $expiresAt,
                'preferences' => ['frequencies' => ['daily'], 'categories' => []],
                'consented_at' => now(),
                'consent_ip_hash' => $ipHash,
                'subscribed_at' => now(),
            ]);
        } else {
            // Pending or unsubscribed user re-subscribing with fresh consent
            $subscriber->update([
                'locale' => $locale,
                'status' => 'pending',
                'verification_token_hash' => $tokenHash,
                'verification_expires_at' => $expiresAt,
                'unsubscribed_at' => null,
                'consented_at' => now(),
                'consent_ip_hash' => $ipHash,
            ]);
        }

        $verificationUrl = URL::temporarySignedRoute(
            'newsletter.verify',
            $expiresAt,
            ['subscriber' => $subscriber->id, 'token' => $rawToken]
        );

        Mail::to($subscriber->email)->queue(new NewsletterVerificationMail($subscriber, $verificationUrl));
    }

    public function resendVerification(string $rawEmail): void
    {
        $email = mb_strtolower(trim($rawEmail));
        $subscriber = NewsletterSubscriber::where('email', $email)->where('status', 'pending')->first();

        if (! $subscriber) {
            return;
        }

        $rawToken = Str::random(48);
        $expiresAt = now()->addHours(24);

        $subscriber->update([
            'verification_token_hash' => hash('sha256', $rawToken),
            'verification_expires_at' => $expiresAt,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'newsletter.verify',
            $expiresAt,
            ['subscriber' => $subscriber->id, 'token' => $rawToken]
        );

        Mail::to($subscriber->email)->queue(new NewsletterVerificationMail($subscriber, $verificationUrl));
    }

    /**
     * @return string 'verified' | 'expired' | 'invalid'
     */
    public function verifyToken(NewsletterSubscriber $subscriber, string $rawToken): string
    {
        if (blank($subscriber->verification_token_hash)) {
            return 'invalid';
        }

        if (! hash_equals($subscriber->verification_token_hash, hash('sha256', $rawToken))) {
            return 'invalid';
        }

        if ($subscriber->verification_expires_at === null || $subscriber->verification_expires_at->isPast()) {
            return 'expired';
        }

        $subscriber->update([
            'status' => 'active',
            'verified_at' => now(),
            'verification_token_hash' => null,
            'verification_expires_at' => null,
        ]);

        return 'verified';
    }

    public function unsubscribe(NewsletterSubscriber $subscriber): void
    {
        $subscriber->update([
            'status' => 'unsubscribed',
            'unsubscribed_at' => now(),
            'verification_token_hash' => null,
            'verification_expires_at' => null,
        ]);
    }

    /**
     * @param  array<int, string>  $frequencies
     * @param  array<int, int>  $categories
     */
    public function updatePreferences(NewsletterSubscriber $subscriber, string $locale, array $frequencies, array $categories): void
    {
        $allowedFreq = array_values(array_intersect($frequencies, ['daily', 'weekly', 'breaking']));
        $cleanCats = array_values(array_unique(array_map('intval', $categories)));

        $subscriber->update([
            'locale' => $locale === 'en' ? 'en' : 'bn',
            'preferences' => [
                'frequencies' => $allowedFreq,
                'categories' => $cleanCats,
            ],
        ]);
    }

    public function preferencesUrl(NewsletterSubscriber $subscriber): string
    {
        return URL::signedRoute('newsletter.preferences', ['subscriber' => $subscriber->id]);
    }

    public function unsubscribeUrl(NewsletterSubscriber $subscriber): string
    {
        return URL::signedRoute('newsletter.unsubscribe', ['subscriber' => $subscriber->id]);
    }
}
