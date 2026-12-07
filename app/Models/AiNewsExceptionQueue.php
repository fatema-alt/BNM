<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsExceptionQueue extends Model
{
    protected $table = 'ai_news_exception_queue';

    protected $fillable = [
        'source_article_id',
        'draft_article_id',
        'reason_code',
        'severity',
        'details',
        'status',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(AiNewsSourceArticle::class, 'source_article_id');
    }

    public function draftArticle(): BelongsTo
    {
        return $this->belongsTo(Article::class, 'draft_article_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
