<?php

namespace App\Services\Portal;

use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\NewsletterSubscriber;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NewsletterDigestService
{
    /**
     * Build and dispatch a daily top-stories digest via Brevo, Mailchimp, or log fallback.
     *
     * @return array{sent: int, provider: string, subject: string}
     */
    public function sendDailyDigest(string $locale = 'bn'): array
    {
        $stories = Article::with('category')
            ->published()
            ->forLocale($locale)
            ->orderByDesc('views_count')
            ->latest('published_at')
            ->limit(5)
            ->get();

        $subscribers = NewsletterSubscriber::where('status', 'active')->get();
        $subject = $locale === 'en'
            ? 'BNM Daily Top Stories — ' . now()->format('d M Y')
            : 'বিএনএম দৈনিক শীর্ষ সংবাদ — ' . now()->format('d M Y');

        if ($subscribers->isEmpty() || $stories->isEmpty()) {
            return ['sent' => 0, 'provider' => 'none', 'subject' => $subject];
        }

        $html = view('emails.daily-digest', [
            'stories' => $stories,
            'locale' => $locale,
            'subject' => $subject,
        ])->render();

        $provider = AiNewsSetting::getValue('newsletter_provider', 'log') ?? 'log';

        if ($provider === 'brevo') {
            $apiKey = AiNewsSetting::getEncrypted('brevo_api_key');
            $senderEmail = AiNewsSetting::getValue('site_contact_email', 'news@bangladeshnewsmedia.net');
            if ($apiKey) {
                $sent = 0;
                foreach ($subscribers->chunk(50) as $batch) {
                    $res = Http::withHeaders(['api-key' => $apiKey])
                        ->timeout(12)
                        ->post('https://api.brevo.com/v3/smtp/email', [
                            'sender' => ['name' => 'Bangladesh News Media', 'email' => $senderEmail],
                            'to' => $batch->map(fn ($s) => ['email' => $s->email])->values()->all(),
                            'subject' => $subject,
                            'htmlContent' => $html,
                        ]);
                    if ($res->successful()) {
                        $sent += $batch->count();
                    }
                }

                return ['sent' => $sent, 'provider' => 'brevo', 'subject' => $subject];
            }
        }

        if ($provider === 'mailchimp') {
            $apiKey = AiNewsSetting::getEncrypted('mailchimp_api_key');
            $listId = AiNewsSetting::getValue('mailchimp_list_id');
            if ($apiKey && $listId && str_contains($apiKey, '-')) {
                $dc = substr($apiKey, strrpos($apiKey, '-') + 1);
                $base = "https://{$dc}.api.mailchimp.com/3.0";
                $campaign = Http::withBasicAuth('anystring', $apiKey)->timeout(10)->post("{$base}/campaigns", [
                    'type' => 'regular',
                    'recipients' => ['list_id' => $listId],
                    'settings' => [
                        'subject_line' => $subject,
                        'from_name' => 'Bangladesh News Media',
                        'reply_to' => AiNewsSetting::getValue('site_contact_email', 'news@bangladeshnewsmedia.net'),
                    ],
                ]);
                if ($campaign->successful() && ($cid = $campaign->json('id'))) {
                    Http::withBasicAuth('anystring', $apiKey)->put("{$base}/campaigns/{$cid}/content", ['html' => $html]);
                    Http::withBasicAuth('anystring', $apiKey)->post("{$base}/campaigns/{$cid}/actions/send");

                    return ['sent' => $subscribers->count(), 'provider' => 'mailchimp', 'subject' => $subject];
                }
            }
        }

        Log::info('BNM Daily Digest prepared (log mode)', [
            'subject' => $subject,
            'subscribers' => $subscribers->count(),
            'stories' => $stories->pluck('title')->all(),
        ]);

        return ['sent' => $subscribers->count(), 'provider' => 'log', 'subject' => $subject];
    }
}
