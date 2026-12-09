<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BreakingTicker extends Model
{
    protected $fillable = [
        'locale',
        'title',
        'url',
        'article_id',
        'sort_order',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->where(function (Builder $q) {
                $q->whereNull('expires_at')->orWhere('expires_at', '>', now());
            });
    }

    public function targetUrl(): string
    {
        if (filled($this->url)) {
            return $this->url;
        }

        if ($this->article) {
            return $this->article->localizedUrl();
        }

        return $this->locale === 'en' ? route('en.latest') : route('bn.latest');
    }
}
