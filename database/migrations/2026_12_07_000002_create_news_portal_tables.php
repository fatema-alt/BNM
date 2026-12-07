<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name_bn');
            $table->string('name_en');
            $table->string('slug')->unique();
            $table->string('color')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('show_in_nav')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name_bn');
            $table->string('name_en');
            $table->string('slug')->unique();
            $table->boolean('is_trending')->default(false);
            $table->timestamps();
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->string('short_code', 12)->unique();
            $table->uuid('translation_group_id')->nullable()->index();
            $table->string('locale', 5)->default('bn')->index();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $table->string('kicker')->nullable();
            $table->string('title');
            $table->string('subtitle')->nullable();
            $table->text('excerpt')->nullable();
            $table->longText('body');
            $table->string('featured_image')->nullable();
            $table->string('featured_image_caption')->nullable();
            $table->string('article_type')->default('standard')->index(); // standard, video, reel, gallery
            $table->string('video_url')->nullable();
            $table->string('dateline')->nullable();
            $table->string('status')->default('draft')->index(); // draft, in_review, scheduled, published
            $table->boolean('is_breaking')->default(false)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->unsignedBigInteger('views_count')->default(0)->index();
            $table->timestamps();

            $table->index(['locale', 'status', 'published_at']);
        });

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['article_id', 'tag_id']);
        });

        Schema::create('homepage_slots', function (Blueprint $table) {
            $table->id();
            $table->string('locale', 5)->default('bn');
            $table->string('slot_group')->index(); // hero_lead, hero_left, hero_sub, video_top, opinion_rail
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();

            $table->index(['locale', 'slot_group', 'position']);
        });

        Schema::create('ad_placements', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('zone')->index(); // header_banner, sidebar_top, in_article, footer_anchor
            $table->string('locale', 5)->default('all'); // all, bn, en
            $table->string('type')->default('image'); // image, html_script
            $table->string('image_path')->nullable();
            $table->string('target_url')->nullable();
            $table->text('code_snippet')->nullable();
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ad_placements');
        Schema::dropIfExists('homepage_slots');
        Schema::dropIfExists('article_tag');
        Schema::dropIfExists('articles');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
