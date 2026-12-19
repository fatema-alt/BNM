<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsletterSubscriber extends Model
{
    public const STATUSES = [
        'pending' => 'Pending Verification',
        'active' => 'Active',
        'unsubscribed' => 'Unsubscribed',
        'bounced' => 'Bounced',
        'suppressed' => 'Suppressed',
    ];

    protected $fillable = [
        'email',
        'locale',
        'status',
        'verification_token_hash',
        'verification_expires_at',
        'verified_at',
        'unsubscribed_at',
        'source',
        'preferences',
        'preference_token_hash',
        'consented_at',
        'consent_ip_hash',
        'provider_sync_status',
        'subscribed_at',
    ];

    protected $hidden = [
        'verification_token_hash',
        'preference_token_hash',
        'consent_ip_hash',
    ];

    protected function casts(): array
    {
        return [
            'subscribed_at' => 'datetime',
            'verification_expires_at' => 'datetime',
            'verified_at' => 'datetime',
            'unsubscribed_at' => 'datetime',
            'consented_at' => 'datetime',
            'preferences' => 'array',
        ];
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class, 'subscriber_id');
    }

    public function isEmailable(): bool
    {
        return $this->status === 'active';
    }
}
