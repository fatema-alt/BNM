<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NewsletterCampaign extends Model
{
    public const TYPES = [
        'daily_digest' => 'Daily Digest',
        'weekly_digest' => 'Weekly Digest',
        'breaking_alert' => 'Breaking News Alert',
        'custom' => 'Custom Campaign',
    ];

    public const STATUSES = [
        'draft' => 'Draft',
        'pending_approval' => 'Pending Approval',
        'approved' => 'Approved',
        'scheduled' => 'Scheduled',
        'sending' => 'Sending',
        'sent' => 'Sent',
        'partially_failed' => 'Partially Failed',
        'failed' => 'Failed',
    ];

    protected $fillable = [
        'title',
        'subject',
        'locale',
        'type',
        'status',
        'intro_text',
        'closing_text',
        'article_ids',
        'segment_filter',
        'is_ai_generated',
        'scheduled_at',
        'sent_at',
        'created_by',
        'approved_by',
        'approved_at',
        'total_recipients',
        'queued_count',
        'sent_count',
        'delivered_count',
        'bounced_count',
        'failed_count',
        'complained_count',
    ];

    protected function casts(): array
    {
        return [
            'article_ids' => 'array',
            'segment_filter' => 'array',
            'is_ai_generated' => 'boolean',
            'scheduled_at' => 'datetime',
            'sent_at' => 'datetime',
            'approved_at' => 'datetime',
            'total_recipients' => 'integer',
            'queued_count' => 'integer',
            'sent_count' => 'integer',
            'delivered_count' => 'integer',
            'bounced_count' => 'integer',
            'failed_count' => 'integer',
            'complained_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(NewsletterDelivery::class, 'campaign_id');
    }

    public function isApprovedForDispatch(): bool
    {
        return in_array($this->status, ['approved', 'scheduled'], true)
            && $this->approved_by !== null;
    }
}
