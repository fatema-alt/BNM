<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Tag extends Model
{
    protected $fillable = [
        'name_bn',
        'name_en',
        'slug',
        'is_trending',
    ];

    protected function casts(): array
    {
        return [
            'is_trending' => 'boolean',
        ];
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class);
    }

    public function label(string $locale = 'bn'): string
    {
        return $locale === 'en' ? $this->name_en : $this->name_bn;
    }
}
