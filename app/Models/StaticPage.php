<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StaticPage extends Model
{
    protected $fillable = [
        'slug',
        'title_bn',
        'title_en',
        'body_bn',
        'body_en',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function title(string $locale = 'bn'): string
    {
        return $locale === 'en' ? $this->title_en : $this->title_bn;
    }

    public function body(string $locale = 'bn'): string
    {
        return $locale === 'en' ? $this->body_en : $this->body_bn;
    }
}
