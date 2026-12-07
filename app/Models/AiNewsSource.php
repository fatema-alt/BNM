<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiNewsSource extends Model
{
    public const PERMITTED_STATUSES = [
        'authorized',
        'licensed',
        'creative_commons',
        'public_domain',
    ];

    protected $fillable = [
        'name',
        'website_url',
        'feed_url',
        'api_endpoint',
        'api_key',
        'source_type',
        'language',
        'target_language',
        'country',
        'default_category_id',
        'default_subcategory_id',
        'scan_interval_minutes',
        'is_enabled',
        'attribution_url',
        'permission_status',
        'reliability_rating',
        'publishing_mode',
        'writing_style',
        'custom_writing_instructions',
        'generate_images',
        'rate_limit_per_hour',
        'consecutive_failures',
        'last_scanned_at',
        'last_successful_scan_at',
        'last_error',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'is_enabled' => 'boolean',
            'generate_images' => 'boolean',
            'last_scanned_at' => 'datetime',
            'last_successful_scan_at' => 'datetime',
        ];
    }

    public function defaultCategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'default_category_id');
    }

    public function defaultSubcategory(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'default_subcategory_id');
    }

    public function scans(): HasMany
    {
        return $this->hasMany(AiNewsSourceScan::class, 'source_id');
    }

    public function sourceArticles(): HasMany
    {
        return $this->hasMany(AiNewsSourceArticle::class, 'source_id');
    }

    public function allowsFullAiGeneration(): bool
    {
        return in_array($this->permission_status, self::PERMITTED_STATUSES, true);
    }

    public function isDueForScan(): bool
    {
        if (! $this->is_enabled || $this->publishing_mode === 'disabled') {
            return false;
        }

        if (! $this->last_scanned_at) {
            return true;
        }

        return $this->last_scanned_at->addMinutes($this->scan_interval_minutes)->isPast();
    }
}
