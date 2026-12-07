<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsFactCheck extends Model
{
    protected $fillable = [
        'source_article_id',
        'extracted_facts',
        'confirmed_facts',
        'unverified_claims',
        'contradictions',
        'is_high_impact',
        'verification_status',
        'verification_notes',
    ];

    protected function casts(): array
    {
        return [
            'extracted_facts' => 'array',
            'confirmed_facts' => 'array',
            'unverified_claims' => 'array',
            'contradictions' => 'array',
            'is_high_impact' => 'boolean',
        ];
    }

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(AiNewsSourceArticle::class, 'source_article_id');
    }
}
