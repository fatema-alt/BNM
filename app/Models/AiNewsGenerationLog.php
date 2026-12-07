<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsGenerationLog extends Model
{
    protected $fillable = [
        'source_id',
        'source_article_id',
        'article_id',
        'processing_job_id',
        'original_headline',
        'generated_headline',
        'ai_provider',
        'ai_model',
        'input_tokens',
        'output_tokens',
        'cost_estimate_usd',
        'duration_ms',
        'image_status',
        'verification_status',
        'publishing_status',
        'error_message',
    ];

    public function source(): BelongsTo
    {
        return $this->belongsTo(AiNewsSource::class, 'source_id');
    }

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(AiNewsSourceArticle::class, 'source_article_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
