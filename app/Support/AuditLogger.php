<?php

namespace App\Support;

use App\Models\AiNewsAuditLog;
use Illuminate\Support\Facades\Schema;

class AuditLogger
{
    /**
     * @param  array<string, mixed>  $context
     */
    public static function log(string $action, ?string $targetType = null, ?int $targetId = null, array $context = []): void
    {
        if (! Schema::hasTable('ai_news_audit_logs')) {
            return;
        }

        AiNewsAuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'context' => $context,
            'ip_address' => request()?->ip(),
        ]);
    }
}
