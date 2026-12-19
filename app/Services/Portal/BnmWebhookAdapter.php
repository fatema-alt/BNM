<?php

namespace App\Services\Portal;

use App\Services\Portal\Contracts\NewsletterWebhookAdapterInterface;
use Illuminate\Http\Request;

class BnmWebhookAdapter implements NewsletterWebhookAdapterInterface
{
    public function verifySignature(Request $request, string $secret): bool
    {
        if ($secret === '') {
            return false;
        }

        $signature = (string) $request->header('X-BNM-Webhook-Signature', '');
        $timestamp = (string) $request->header('X-BNM-Webhook-Timestamp', '');

        // Require both signature and fresh numeric timestamp
        if ($signature === '' || $timestamp === '' || ! ctype_digit($timestamp)) {
            return false;
        }

        if (abs(now()->timestamp - (int) $timestamp) > 300) {
            return false;
        }

        // Cryptographically bind timestamp to raw request body: HMAC-SHA256(secret, timestamp + "." + raw_body)
        $signedPayload = "{$timestamp}." . $request->getContent();
        $expected = hash_hmac('sha256', $signedPayload, $secret);

        return hash_equals($expected, $signature);
    }

    public function normalizePayload(Request $request): array
    {
        $data = $request->validate([
            'event' => ['required', 'in:delivered,bounced,complained'],
            'delivery_id' => ['nullable', 'integer'],
            'email' => ['nullable', 'email'],
            'provider_message_id' => ['nullable', 'string', 'max:180'],
            'event_id' => ['nullable', 'string', 'max:120'],
        ]);

        return [
            'event' => $data['event'],
            'delivery_id' => isset($data['delivery_id']) ? (int) $data['delivery_id'] : null,
            'provider_message_id' => $data['provider_message_id'] ?? null,
            'email' => isset($data['email']) ? mb_strtolower(trim($data['email'])) : null,
            'event_id' => $data['event_id'] ?? null,
        ];
    }
}
