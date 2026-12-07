<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiNewsSourceScan extends Model
{
    protected $fillable = [
        'source_id',
        'status',
        'items_found',
        'new_items',
        'duplicates_skipped',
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

    public function source(): BelongsTo
    {
        return $this->belongsTo(AiNewsSource::class, 'source_id');
    }
}
