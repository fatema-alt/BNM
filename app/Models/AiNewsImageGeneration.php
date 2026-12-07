<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsImageGeneration extends Model
{
    protected $fillable = [
        'source_article_id',
        'article_id',
        'provider',
        'model',
        'prompt',
        'style',
        'aspect_ratio',
        'local_path',
        'alt_text',
        'provider_response_id',
        'cost_estimate_usd',
        'attempts',
        'status',
        'error_message',
    ];

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(AiNewsSourceArticle::class, 'source_article_id');
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'article_id');
    }
}
