<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VideoReel extends Model
{
    protected $fillable = [
        'platform',
        'url',
        'title',
        'thumbnail_url',
        'locale',
        'show_on_homepage',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'show_on_homepage' => 'boolean',
        ];
    }
}
