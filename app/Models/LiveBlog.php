<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveBlog extends Model
{
    protected $fillable = [
        'locale',
        'title',
        'slug',
        'summary',
        'is_live',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'is_live' => 'boolean',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LiveBlogEntry::class)->orderByDesc('is_pinned')->orderByDesc('published_at');
    }

    public function url(): string
    {
        return $this->locale === 'en'
            ? route('en.live.show', ['slug' => $this->slug])
            : route('bn.live.show', ['slug' => $this->slug]);
    }
}
