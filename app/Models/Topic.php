<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Topic extends Model
{
    protected $fillable = [
        'name_bn',
        'name_en',
        'slug',
        'description_bn',
        'description_en',
        'cover_image',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_topic');
    }

    public function label(string $locale = 'bn'): string
    {
        return $locale === 'en' ? $this->name_en : $this->name_bn;
    }

    public function description(string $locale = 'bn'): ?string
    {
        return $locale === 'en' ? $this->description_en : $this->description_bn;
    }

    public function url(string $locale = 'bn'): string
    {
        return $locale === 'en'
            ? route('en.topic.show', ['slug' => $this->slug])
            : route('bn.topic.show', ['slug' => $this->slug]);
    }
}
