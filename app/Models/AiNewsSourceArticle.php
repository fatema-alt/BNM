<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AiNewsSourceArticle extends Model
{
    protected $fillable = [
        'source_id',
        'ai_news_event_id',
        'published_article_id',
        'external_id',
        'source_url',
        'canonical_url',
        'canonical_url_hash',
        'original_headline',
        'headline_hash',
        'content_fingerprint',
        'permitted_excerpt',
        'metadata',
        'source_published_at',
        'permission_snapshot',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'source_published_at' => 'datetime',
        ];
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(AiNewsSource::class, 'source_id');
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(AiNewsEvent::class, 'ai_news_event_id');
    }

    public function publishedArticle(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'published_article_id');
    }

    public function factCheck(): HasOne
    {
        return $this->hasOne(AiNewsFactCheck::class, 'source_article_id')->latestOfMany();
    }

    public function processingJobs(): HasMany
    {
        return $this->hasMany(AiNewsProcessingJob::class, 'source_article_id');
    }

    public function exceptions(): HasMany
    {
        return $this->hasMany(AiNewsExceptionQueue::class, 'source_article_id');
    }
}
