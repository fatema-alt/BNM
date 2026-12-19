<?php

namespace App\Services\Portal\Contracts;

use Illuminate\Http\Request;

interface NewsletterWebhookAdapterInterface
{
    /**
     * Verify the webhook authenticity against the raw request payload.
     */
    public function verifySignature(Request $request, string $secret): bool;

    /**
     * Normalize provider payload into ['event' => 'delivered|bounced|complained', 'delivery_id' => ?int, 'provider_message_id' => ?string, 'email' => ?string, 'event_id' => ?string].
     *
     * @return array{event: string, delivery_id: ?int, provider_message_id: ?string, email: ?string, event_id: ?string}
     */
    public function normalizePayload(Request $request): array;
}
