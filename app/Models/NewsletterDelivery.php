<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NewsletterDelivery extends Model
{
    public const STATUSES = [
        'queued' => 'Queued',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'delivered' => 'Delivered',
        'uncertain' => 'Uncertain (Verify Delivery)',
        'bounced' => 'Bounced',
        'failed' => 'Failed',
        'complained' => 'Complained',
    ];

    protected $fillable = [
        'campaign_id',
        'subscriber_id',
        'status',
        'provider',
        'rfc_message_id',
        'provider_message_id',
        'idempotency_key',
        'attempts',
        'error_message',
        'sent_at',
        'delivered_at',
        'bounced_at',
        'failed_at',
        'complained_at',
    ];

    protected function casts(): array
    {
        return [
            'attempts' => 'integer',
            'sent_at' => 'datetime',
            'delivered_at' => 'datetime',
            'bounced_at' => 'datetime',
            'failed_at' => 'datetime',
            'complained_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(NewsletterCampaign::class, 'campaign_id');
    }

    public function subscriber(): BelongsTo
    {
        return $this->belongsTo(NewsletterSubscriber::class, 'subscriber_id');
    }
}
