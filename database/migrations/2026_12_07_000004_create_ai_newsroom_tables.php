<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            Schema::create('notifications', function (Blueprint $table) {
                $table->uuid('id')->primary();
                $table->string('type');
                $table->morphs('notifiable');
                $table->text('data');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::create('ai_news_provider_configs', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('capability')->index(); // text | image
            $table->string('provider'); // openai | gemini | anthropic | mock
            $table->text('api_key')->nullable(); // encrypted cast
            $table->string('model');
            $table->decimal('temperature', 3, 2)->default(0.30);
            $table->unsignedInteger('max_tokens')->default(2000);
            $table->unsignedInteger('timeout_seconds')->default(45);
            $table->unsignedInteger('retry_limit')->default(3);
            $table->string('image_quality')->default('standard');
            $table->string('image_size')->default('1792x1024');
            $table->string('image_style')->default('editorial illustration');
            $table->decimal('monthly_budget_usd', 10, 2)->default(50.00);
            $table->decimal('current_month_spend_usd', 10, 4)->default(0);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_news_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('website_url');
            $table->string('feed_url')->nullable();
            $table->string('api_endpoint')->nullable();
            $table->text('api_key')->nullable(); // encrypted cast
            $table->string('source_type')->default('rss'); // rss | atom | news_api | authorized_feed | structured_feed
            $table->string('language', 5)->default('bn'); // bn | en
            $table->string('target_language', 5)->default('bn'); // bn | en
            $table->string('country', 10)->default('BD');
            $table->foreignId('default_category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('default_subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->unsignedInteger('scan_interval_minutes')->default(15); // 5, 10, 15, 30, 60
            $table->boolean('is_enabled')->default(true)->index();
            $table->string('attribution_url')->nullable();
            $table->string('permission_status')->default('unknown'); // authorized | licensed | creative_commons | public_domain | metadata_only | unknown | restricted
            $table->unsignedTinyInteger('reliability_rating')->default(7); // 1-10
            $table->string('publishing_mode')->default('full_auto'); // full_auto | review_required | disabled
            $table->string('writing_style')->default('professional_newspaper');
            $table->text('custom_writing_instructions')->nullable();
            $table->boolean('generate_images')->default(true);
            $table->unsignedInteger('rate_limit_per_hour')->default(20);
            $table->unsignedInteger('consecutive_failures')->default(0);
            $table->timestamp('last_scanned_at')->nullable();
            $table->timestamp('last_successful_scan_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_source_scans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('ai_news_sources')->cascadeOnDelete();
            $table->string('status')->default('running'); // running | completed | failed | skipped_lock
            $table->unsignedInteger('items_found')->default(0);
            $table->unsignedInteger('new_items')->default(0);
            $table->unsignedInteger('duplicates_skipped')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('event_fingerprint', 64)->unique();
            $table->foreignId('primary_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->unsignedInteger('source_count')->default(1);
            $table->boolean('is_high_impact')->default(false);
            $table->timestamp('first_seen_at')->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_source_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->constrained('ai_news_sources')->cascadeOnDelete();
            $table->foreignId('ai_news_event_id')->nullable()->constrained('ai_news_events')->nullOnDelete();
            $table->foreignId('published_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('external_id')->nullable()->index();
            $table->string('source_url');
            $table->string('canonical_url')->index();
            $table->string('canonical_url_hash', 64)->unique();
            $table->string('original_headline');
            $table->string('headline_hash', 64)->index();
            $table->string('content_fingerprint', 64)->index();
            $table->text('permitted_excerpt')->nullable(); // Only permitted summary/metadata, never copyrighted full-text
            $table->json('metadata')->nullable();
            $table->timestamp('source_published_at')->nullable();
            $table->string('permission_snapshot')->default('unknown');
            $table->string('status')->default('detected')->index(); // detected | queued | processing | published | review_hold | exception | duplicate | metadata_only | failed
            $table->timestamps();
        });

        Schema::create('ai_news_processing_jobs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_article_id')->constrained('ai_news_source_articles')->cascadeOnDelete();
            $table->string('job_uuid', 64)->unique();
            $table->string('current_step')->default('queued');
            $table->string('status')->default('pending')->index(); // pending | running | completed | failed | held
            $table->unsignedInteger('attempts')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->text('error_message')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_fact_checks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_article_id')->constrained('ai_news_source_articles')->cascadeOnDelete();
            $table->json('extracted_facts');
            $table->json('confirmed_facts')->nullable();
            $table->json('unverified_claims')->nullable();
            $table->json('contradictions')->nullable();
            $table->boolean('is_high_impact')->default(false);
            $table->string('verification_status')->default('pending'); // verified | needs_review | contradictory | insufficient_data
            $table->text('verification_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_generation_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_id')->nullable()->constrained('ai_news_sources')->nullOnDelete();
            $table->foreignId('source_article_id')->nullable()->constrained('ai_news_source_articles')->nullOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('processing_job_id', 64)->nullable()->index();
            $table->string('original_headline')->nullable();
            $table->string('generated_headline')->nullable();
            $table->string('ai_provider')->nullable();
            $table->string('ai_model')->nullable();
            $table->unsignedInteger('input_tokens')->default(0);
            $table->unsignedInteger('output_tokens')->default(0);
            $table->decimal('cost_estimate_usd', 10, 5)->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('image_status')->default('skipped');
            $table->string('verification_status')->default('pending');
            $table->string('publishing_status')->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_image_generations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_article_id')->nullable()->constrained('ai_news_source_articles')->cascadeOnDelete();
            $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('provider');
            $table->string('model');
            $table->text('prompt');
            $table->string('style')->nullable();
            $table->string('aspect_ratio')->default('16:9');
            $table->string('local_path')->nullable();
            $table->string('alt_text')->nullable();
            $table->string('provider_response_id')->nullable();
            $table->decimal('cost_estimate_usd', 10, 5)->default(0);
            $table->unsignedInteger('attempts')->default(1);
            $table->string('status')->default('pending'); // pending | completed | failed | fallback_used
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_automation_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('locale', 5)->default('bn');
            $table->json('keywords'); // e.g. ["cricket", "football", "ক্রিকেট"]
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->text('writing_instructions')->nullable();
            $table->unsignedInteger('priority')->default(10);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ai_news_exception_queue', function (Blueprint $table) {
            $table->id();
            $table->foreignId('source_article_id')->constrained('ai_news_source_articles')->cascadeOnDelete();
            $table->foreignId('draft_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->string('reason_code')->index(); // insufficient_rights | unverified_facts | contradiction | high_impact | ai_failure | image_failure | uncertain_duplicate | safety_check_failed | review_required
            $table->string('severity')->default('medium'); // low | medium | high | critical
            $table->text('details');
            $table->string('status')->default('open')->index(); // open | approved | rejected | retried
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('ai_news_api_usage', function (Blueprint $table) {
            $table->id();
            $table->date('usage_date')->index();
            $table->string('provider');
            $table->string('capability'); // text | image
            $table->unsignedBigInteger('requests_count')->default(0);
            $table->unsignedBigInteger('tokens_used')->default(0);
            $table->unsignedBigInteger('images_generated')->default(0);
            $table->decimal('estimated_cost_usd', 10, 5)->default(0);
            $table->timestamps();

            $table->unique(['usage_date', 'provider', 'capability']);
        });

        Schema::create('ai_news_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action')->index();
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('context')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_news_audit_logs');
        Schema::dropIfExists('ai_news_api_usage');
        Schema::dropIfExists('ai_news_exception_queue');
        Schema::dropIfExists('ai_news_automation_rules');
        Schema::dropIfExists('ai_news_image_generations');
        Schema::dropIfExists('ai_news_generation_logs');
        Schema::dropIfExists('ai_news_fact_checks');
        Schema::dropIfExists('ai_news_processing_jobs');
        Schema::dropIfExists('ai_news_source_articles');
        Schema::dropIfExists('ai_news_events');
        Schema::dropIfExists('ai_news_source_scans');
        Schema::dropIfExists('ai_news_sources');
        Schema::dropIfExists('ai_news_provider_configs');
    }
};
