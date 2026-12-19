<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('newsletter_subscribers')) {
            Schema::table('newsletter_subscribers', function (Blueprint $table) {
                if (! Schema::hasColumn('newsletter_subscribers', 'verification_token_hash')) {
                    $table->string('verification_token_hash', 64)->nullable()->index()->after('status');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'verification_expires_at')) {
                    $table->timestamp('verification_expires_at')->nullable()->after('verification_token_hash');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'verified_at')) {
                    $table->timestamp('verified_at')->nullable()->after('verification_expires_at');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'unsubscribed_at')) {
                    $table->timestamp('unsubscribed_at')->nullable()->after('verified_at');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'source')) {
                    $table->string('source', 40)->default('portal_form')->after('unsubscribed_at');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'preferences')) {
                    $table->json('preferences')->nullable()->after('source');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'preference_token_hash')) {
                    $table->string('preference_token_hash', 64)->nullable()->unique()->after('preferences');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'consented_at')) {
                    $table->timestamp('consented_at')->nullable()->after('preference_token_hash');
                }
                if (! Schema::hasColumn('newsletter_subscribers', 'consent_ip_hash')) {
                    $table->string('consent_ip_hash', 64)->nullable()->after('consented_at');
                }
            });
        }

        if (! Schema::hasTable('newsletter_campaigns')) {
            Schema::create('newsletter_campaigns', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->string('subject');
                $table->string('locale', 5)->default('bn')->index();
                $table->string('type', 30)->default('daily_digest')->index(); // daily_digest | weekly_digest | breaking_alert | custom
                $table->string('status', 25)->default('draft')->index(); // draft | pending_approval | approved | scheduled | sending | sent | partially_failed | failed
                $table->text('intro_text')->nullable();
                $table->text('closing_text')->nullable();
                $table->json('article_ids')->nullable();
                $table->json('segment_filter')->nullable();
                $table->boolean('is_ai_generated')->default(false);
                $table->timestamp('scheduled_at')->nullable()->index();
                $table->timestamp('sent_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->unsignedInteger('total_recipients')->default(0);
                $table->unsignedInteger('queued_count')->default(0);
                $table->unsignedInteger('sent_count')->default(0);
                $table->unsignedInteger('delivered_count')->default(0);
                $table->unsignedInteger('bounced_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('complained_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('newsletter_deliveries')) {
            Schema::create('newsletter_deliveries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('campaign_id')->constrained('newsletter_campaigns')->cascadeOnDelete();
                $table->foreignId('subscriber_id')->constrained('newsletter_subscribers')->cascadeOnDelete();
                $table->string('status', 25)->default('queued')->index(); // queued | sent | delivered | bounced | failed | complained
                $table->string('provider', 30)->default('laravel_mail');
                $table->string('provider_message_id', 180)->nullable()->index();
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->text('error_message')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('bounced_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->timestamp('complained_at')->nullable();
                $table->timestamps();
                $table->unique(['campaign_id', 'subscriber_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_deliveries');
        Schema::dropIfExists('newsletter_campaigns');

        if (Schema::hasTable('newsletter_subscribers')) {
            Schema::table('newsletter_subscribers', function (Blueprint $table) {
                foreach ([
                    'consent_ip_hash', 'consented_at', 'preference_token_hash', 'preferences',
                    'source', 'unsubscribed_at', 'verified_at', 'verification_expires_at', 'verification_token_hash',
                ] as $col) {
                    if (Schema::hasColumn('newsletter_subscribers', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
