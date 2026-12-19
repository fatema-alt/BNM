<?php

namespace App\Models;

use App\Services\Portal\PortalCacheService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    protected $fillable = [
        'parent_id',
        'name_bn',
        'name_en',
        'slug',
        'color',
        'sort_order',
        'show_in_nav',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'show_in_nav' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => PortalCacheService::invalidateTaxonomyCaches());
        static::deleted(fn () => PortalCacheService::invalidateTaxonomyCaches());
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    public function label(string $locale = 'bn'): string
    {
        return $locale === 'en' ? $this->name_en : $this->name_bn;
    }
}
