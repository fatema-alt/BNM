<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiNewsApiUsage extends Model
{
    protected $table = 'ai_news_api_usage';

    protected $fillable = [
        'usage_date',
        'provider',
        'capability',
        'requests_count',
        'tokens_used',
        'images_generated',
        'estimated_cost_usd',
    ];

    protected function casts(): array
    {
        return [
            'usage_date' => 'date',
            'estimated_cost_usd' => 'float',
        ];
    }
}
