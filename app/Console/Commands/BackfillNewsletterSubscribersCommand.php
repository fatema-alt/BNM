<?php

namespace App\Console\Commands;

use App\Models\AiNewsSetting;
use App\Models\NewsletterSubscriber;
use Illuminate\Console\Command;

class BackfillNewsletterSubscribersCommand extends Command
{
    protected $signature = 'newsletter:backfill-subscribers';

    protected $description = 'Safely backfill legacy AiNewsSetting JSON newsletter subscribers into the canonical newsletter_subscribers table without fabricating consent';

    public function handle(): int
    {
        $raw = AiNewsSetting::getValue('newsletter_subscribers', '[]');
        $decoded = json_decode((string) $raw, true);

        if (! is_array($decoded)) {
            $this->info('No legacy JSON subscribers found.');

            return self::SUCCESS;
        }

        $totalLegacy = count($decoded);
        $imported = 0;
        $existingCount = 0;
        $documentedConsent = 0;
        $requiringConfirmation = 0;
        $invalid = 0;

        foreach ($decoded as $entry) {
            $email = is_array($entry)
                ? mb_strtolower(trim((string) ($entry['email'] ?? '')))
                : mb_strtolower(trim((string) $entry));

            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalid++;

                continue;
            }

            if (NewsletterSubscriber::where('email', $email)->exists()) {
                $existingCount++;

                continue;
            }

            $hasEvidence = is_array($entry) && ! empty($entry['verified_at']) && ! empty($entry['consented_at']);

            NewsletterSubscriber::create([
                'email' => $email,
                'locale' => is_array($entry) && ($entry['locale'] ?? '') === 'en' ? 'en' : 'bn',
                // Never fabricate consent/verification evidence; legacy records without evidence remain pending confirmation
                'status' => $hasEvidence ? 'active' : 'pending',
                'source' => 'json_backfill',
                'verified_at' => $hasEvidence ? $entry['verified_at'] : null,
                'consented_at' => $hasEvidence ? $entry['consented_at'] : null,
                'subscribed_at' => (is_array($entry) && ! empty($entry['subscribed_at'])) ? $entry['subscribed_at'] : now(),
            ]);

            $imported++;
            if ($hasEvidence) {
                $documentedConsent++;
            } else {
                $requiringConfirmation++;
            }
        }

        $this->info(
            "Backfill report — Total legacy: {$totalLegacy} | Imported: {$imported} | Existing: {$existingCount} | Documented consent: {$documentedConsent} | Requiring confirmation: {$requiringConfirmation} | Invalid: {$invalid}"
        );

        return self::SUCCESS;
    }
}
