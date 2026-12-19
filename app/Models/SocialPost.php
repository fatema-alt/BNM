<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SocialPost extends Model
{
    public const STATUSES = [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'scheduled' => 'Scheduled',
        'publishing' => 'Publishing',
        'published' => 'Published',
        'uncertain' => 'Uncertain (Verify Delivery)',
        'failed' => 'Failed',
        'permanently_failed' => 'Permanently Failed',
    ];

    protected $fillable = [
        'article_id',
        'platform',
        'locale',
        'message',
        'target_url',
        'image_url',
        'caption_source',
        'is_ai_generated',
        'status',
        'approved_by',
        'approved_at',
        'scheduled_at',
        'published_at',
        'error_message',
        'attempts',
        'max_attempts',
        'last_attempt_at',
        'provider_post_id',
        'provider_photo_id',
        'idempotency_key',
        'metrics',
    ];

    protected function casts(): array
    {
        return [
            'is_ai_generated' => 'boolean',
            'approved_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'published_at' => 'datetime',
            'last_attempt_at' => 'datetime',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'metrics' => 'array',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isDispatchable(): bool
    {
        return in_array($this->status, ['approved', 'scheduled', 'pending'], true)
            && $this->attempts < ($this->max_attempts ?: 3);
    }

    public function canRetry(): bool
    {
        return $this->status === 'failed'
            && $this->attempts < ($this->max_attempts ?: 3);
    }
}
