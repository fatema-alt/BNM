<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AiNewsEvent extends Model
{
    protected $fillable = [
        'title',
        'event_fingerprint',
        'primary_article_id',
        'source_count',
        'is_high_impact',
        'first_seen_at',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'is_high_impact' => 'boolean',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function primaryArticle(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'primary_article_id');
    }

    public function sourceArticles(): HasMany
    {
        return $this->hasMany(AiNewsSourceArticle::class, 'ai_news_event_id');
    }
}
