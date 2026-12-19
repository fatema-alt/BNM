<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('social_posts')) {
            return;
        }

        Schema::table('social_posts', function (Blueprint $table) {
            if (! Schema::hasColumn('social_posts', 'locale')) {
                $table->string('locale', 5)->default('bn')->after('platform');
            }
            if (! Schema::hasColumn('social_posts', 'image_url')) {
                $table->string('image_url')->nullable()->after('target_url');
            }
            if (! Schema::hasColumn('social_posts', 'caption_source')) {
                $table->string('caption_source', 20)->default('template')->after('image_url');
            }
            if (! Schema::hasColumn('social_posts', 'is_ai_generated')) {
                $table->boolean('is_ai_generated')->default(false)->after('caption_source');
            }
            if (! Schema::hasColumn('social_posts', 'approved_by')) {
                $table->foreignId('approved_by')->nullable()->after('is_ai_generated')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('social_posts', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (! Schema::hasColumn('social_posts', 'attempts')) {
                $table->unsignedTinyInteger('attempts')->default(0)->after('error_message');
            }
            if (! Schema::hasColumn('social_posts', 'max_attempts')) {
                $table->unsignedTinyInteger('max_attempts')->default(3)->after('attempts');
            }
            if (! Schema::hasColumn('social_posts', 'last_attempt_at')) {
                $table->timestamp('last_attempt_at')->nullable()->after('max_attempts');
            }
            if (! Schema::hasColumn('social_posts', 'provider_post_id')) {
                $table->string('provider_post_id', 120)->nullable()->index()->after('last_attempt_at');
            }
            if (! Schema::hasColumn('social_posts', 'idempotency_key')) {
                $table->string('idempotency_key', 64)->nullable()->unique()->after('provider_post_id');
            }
            if (! Schema::hasColumn('social_posts', 'metrics')) {
                $table->json('metrics')->nullable()->after('idempotency_key');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('social_posts')) {
            return;
        }

        Schema::table('social_posts', function (Blueprint $table) {
            foreach (['metrics', 'idempotency_key', 'provider_post_id', 'last_attempt_at', 'max_attempts', 'attempts', 'approved_at', 'approved_by', 'is_ai_generated', 'caption_source', 'image_url', 'locale'] as $col) {
                if (Schema::hasColumn('social_posts', $col)) {
                    if ($col === 'approved_by') {
                        $table->dropConstrainedForeignId('approved_by');
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
