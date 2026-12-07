<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiNewsProviderConfig extends Model
{
    protected $fillable = [
        'name',
        'capability',
        'provider',
        'api_key',
        'model',
        'temperature',
        'max_tokens',
        'timeout_seconds',
        'retry_limit',
        'image_quality',
        'image_size',
        'image_style',
        'monthly_budget_usd',
        'current_month_spend_usd',
        'is_default',
        'is_active',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'temperature' => 'float',
            'monthly_budget_usd' => 'float',
            'current_month_spend_usd' => 'float',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function hasRemainingBudget(): bool
    {
        return $this->monthly_budget_usd <= 0 || $this->current_month_spend_usd < $this->monthly_budget_usd;
    }
}
