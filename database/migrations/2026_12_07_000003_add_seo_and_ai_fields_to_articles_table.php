<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('seo_title')->nullable()->after('subtitle');
            $table->text('meta_description')->nullable()->after('seo_title');
            $table->string('focus_keywords')->nullable()->after('meta_description');
            $table->string('canonical_url')->nullable()->after('focus_keywords');
            $table->string('image_alt')->nullable()->after('featured_image_caption');
            $table->string('source_attribution')->nullable()->after('dateline');
            $table->string('source_url')->nullable()->after('source_attribution');
            $table->boolean('is_ai_generated')->default(false)->index()->after('is_featured');
            $table->json('ai_image_metadata')->nullable()->after('is_ai_generated');
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn([
                'seo_title',
                'meta_description',
                'focus_keywords',
                'canonical_url',
                'image_alt',
                'source_attribution',
                'source_url',
                'is_ai_generated',
                'ai_image_metadata',
            ]);
        });
    }
};
