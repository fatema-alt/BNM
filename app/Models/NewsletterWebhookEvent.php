<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NewsletterWebhookEvent extends Model
{
    protected $fillable = [
        'provider',
        'event_key',
        'event_type',
        'delivery_id',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_id' => 'integer',
            'processed_at' => 'datetime',
        ];
    }
}
