<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsProcessingJob extends Model
{
    protected $fillable = [
        'source_article_id',
        'job_uuid',
        'current_step',
        'status',
        'attempts',
        'duration_ms',
        'error_message',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function sourceArticle(): BelongsTo
    {
        return $this->belongsTo(AiNewsSourceArticle::class, 'source_article_id');
    }
}
