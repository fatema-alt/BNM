<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('video_reels')) {
            Schema::create('video_reels', function (Blueprint $table) {
                $table->id();
                $table->string('platform', 30)->default('youtube')->index(); // youtube | facebook | tiktok
                $table->string('url');
                $table->string('title');
                $table->string('thumbnail_url')->nullable();
                $table->string('locale', 5)->default('bn')->index();
                $table->boolean('show_on_homepage')->default(true)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('article_view_stats')) {
            Schema::create('article_view_stats', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
                $table->date('view_date')->index();
                $table->string('source', 60)->default('direct')->index();
                $table->unsignedInteger('views')->default(0);
                $table->timestamps();
                $table->unique(['article_id', 'view_date', 'source']);
            });
        }

        if (! Schema::hasTable('newsletter_subscribers')) {
            Schema::create('newsletter_subscribers', function (Blueprint $table) {
                $table->id();
                $table->string('email')->unique();
                $table->string('locale', 5)->default('bn');
                $table->string('status', 20)->default('active')->index();
                $table->string('provider_sync_status', 40)->nullable();
                $table->timestamp('subscribed_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('social_posts')) {
            Schema::create('social_posts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('article_id')->nullable()->constrained('articles')->nullOnDelete();
                $table->string('platform', 30)->index(); // facebook | youtube | instagram | x | telegram | whatsapp
                $table->text('message');
                $table->string('target_url')->nullable();
                $table->string('status', 20)->default('pending')->index(); // pending | scheduled | published | failed
                $table->timestamp('scheduled_at')->nullable()->index();
                $table->timestamp('published_at')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('redirects')) {
            Schema::create('redirects', function (Blueprint $table) {
                $table->id();
                $table->string('from_path')->unique();
                $table->string('to_url');
                $table->unsignedSmallInteger('status_code')->default(301);
                $table->unsignedInteger('hits')->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('not_found_logs')) {
            Schema::create('not_found_logs', function (Blueprint $table) {
                $table->id();
                $table->string('path')->unique();
                $table->string('referrer')->nullable();
                $table->unsignedInteger('hits')->default(1);
                $table->timestamp('last_seen_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('articles', 'include_news_schema')) {
            Schema::table('articles', function (Blueprint $table) {
                $table->boolean('include_news_schema')->default(true)->after('canonical_url');
            });
        }

        if (! Schema::hasTable('polls')) {
            Schema::create('polls', function (Blueprint $table) {
                $table->id();
                $table->string('locale', 5)->default('bn')->index();
                $table->string('question');
                $table->boolean('is_active')->default(true)->index();
                $table->timestamp('ends_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('poll_options')) {
            Schema::create('poll_options', function (Blueprint $table) {
                $table->id();
                $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
                $table->string('label');
                $table->unsignedInteger('votes_count')->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('poll_votes')) {
            Schema::create('poll_votes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('poll_id')->constrained('polls')->cascadeOnDelete();
                $table->foreignId('poll_option_id')->constrained('poll_options')->cascadeOnDelete();
                $table->string('ip_hash', 64)->index();
                $table->timestamps();
                $table->unique(['poll_id', 'ip_hash']);
            });
        }

        if (! Schema::hasTable('live_blogs')) {
            Schema::create('live_blogs', function (Blueprint $table) {
                $table->id();
                $table->string('locale', 5)->default('bn')->index();
                $table->string('title');
                $table->string('slug')->unique();
                $table->text('summary')->nullable();
                $table->boolean('is_live')->default(true)->index();
                $table->timestamp('started_at')->useCurrent();
                $table->timestamp('ended_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('live_blog_entries')) {
            Schema::create('live_blog_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('live_blog_id')->constrained('live_blogs')->cascadeOnDelete();
                $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title')->nullable();
                $table->longText('body');
                $table->boolean('is_pinned')->default(false);
                $table->timestamp('published_at')->useCurrent();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('topics')) {
            Schema::create('topics', function (Blueprint $table) {
                $table->id();
                $table->string('name_bn');
                $table->string('name_en');
                $table->string('slug')->unique();
                $table->text('description_bn')->nullable();
                $table->text('description_en')->nullable();
                $table->string('cover_image')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('article_topic')) {
            Schema::create('article_topic', function (Blueprint $table) {
                $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
                $table->foreignId('topic_id')->constrained('topics')->cascadeOnDelete();
                $table->primary(['article_id', 'topic_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('article_topic');
        Schema::dropIfExists('topics');
        Schema::dropIfExists('live_blog_entries');
        Schema::dropIfExists('live_blogs');
        Schema::dropIfExists('poll_votes');
        Schema::dropIfExists('poll_options');
        Schema::dropIfExists('polls');

        Schema::table('articles', function (Blueprint $table) {
            if (Schema::hasColumn('articles', 'include_news_schema')) {
                $table->dropColumn('include_news_schema');
            }
        });

        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('redirects');
        Schema::dropIfExists('social_posts');
        Schema::dropIfExists('newsletter_subscribers');
        Schema::dropIfExists('article_view_stats');
        Schema::dropIfExists('video_reels');
    }
};
