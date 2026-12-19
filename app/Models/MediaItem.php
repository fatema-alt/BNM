<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class MediaItem extends Model
{
    public const CREDIT_TYPES = [
        'BNM' => 'Photo: BNM',
        'Illustration' => 'Illustration',
        'Agency' => 'Photo: Agency',
    ];

    public const LICENSES = [
        'All Rights Reserved' => 'All Rights Reserved (BNM)',
        'AI Editorial' => 'AI Editorial Illustration',
        'Licensed Agency' => 'Licensed Agency',
        'Creative Commons' => 'Creative Commons',
        'Public Domain' => 'Public Domain',
    ];

    protected $fillable = [
        'title',
        'file_path',
        'webp_path',
        'variants',
        'mime_type',
        'file_size',
        'width',
        'height',
        'alt_text',
        'caption',
        'credit_type',
        'photographer',
        'source',
        'license',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'variants' => 'array',
            'file_size' => 'integer',
            'width' => 'integer',
            'height' => 'integer',
        ];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'media_item_id');
    }

    public function url(?string $size = null, bool $preferWebp = true): string
    {
        $path = $this->file_path;

        if ($size && is_array($this->variants) && isset($this->variants[$size])) {
            $variant = $this->variants[$size];
            if ($preferWebp && ! empty($variant['webp'])) {
                $path = $variant['webp'];
            } elseif (! empty($variant['path'])) {
                $path = $variant['path'];
            }
        } elseif ($preferWebp && filled($this->webp_path)) {
            $path = $this->webp_path;
        }

        if (blank($path)) {
            return asset('images/bnm-placeholder.svg');
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return url('/media/' . ltrim($path, '/'));
    }

    public function srcset(bool $preferWebp = true): ?string
    {
        if (! is_array($this->variants) || empty($this->variants)) {
            return null;
        }

        $parts = [];
        foreach (['thumb' => 400, 'medium' => 800, 'large' => 1200] as $size => $defaultWidth) {
            if (! isset($this->variants[$size])) {
                continue;
            }
            $variant = $this->variants[$size];
            $path = ($preferWebp && ! empty($variant['webp'])) ? $variant['webp'] : ($variant['path'] ?? null);
            if (blank($path)) {
                continue;
            }
            $w = (int) ($variant['width'] ?? $defaultWidth);
            $url = Str::startsWith($path, ['http://', 'https://', '/']) ? $path : url('/media/' . ltrim($path, '/'));
            $parts[] = "{$url} {$w}w";
        }

        return empty($parts) ? null : implode(', ', $parts);
    }

    public function formattedCredit(string $locale = 'bn'): string
    {
        $creditType = $this->credit_type ?: 'BNM';
        $who = $this->photographer ?: ($this->source ?: '');

        if ($creditType === 'Illustration') {
            $prefix = $locale === 'bn' ? 'অলংকরণ' : 'Illustration';
            $by = $who !== '' ? $who : ($locale === 'bn' ? 'বিএনএম' : 'BNM');

            return "{$prefix}: {$by}";
        }

        if ($creditType === 'Agency') {
            $prefix = $locale === 'bn' ? 'ছবি' : 'Photo';
            $by = $who !== '' ? $who : ($locale === 'bn' ? 'এজেন্সি' : 'Agency');

            return "{$prefix}: {$by}";
        }

        $prefix = $locale === 'bn' ? 'ছবি' : 'Photo';
        $by = $who !== '' ? $who : ($locale === 'bn' ? 'বিএনএম' : 'BNM');

        return "{$prefix}: {$by}";
    }
}
