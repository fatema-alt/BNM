<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->index(['category_id', 'locale', 'status', 'published_at'], 'idx_articles_cat_locale_status_pub');
            $table->index(['locale', 'status', 'views_count'], 'idx_articles_locale_status_views');
            $table->index(['locale', 'status', 'is_breaking', 'published_at'], 'idx_articles_breaking');
            $table->index(['article_type', 'locale', 'status', 'published_at'], 'idx_articles_type_locale_status');
        });

        Schema::table('ad_placements', function (Blueprint $table) {
            $table->index(['zone', 'is_active', 'locale'], 'idx_ads_zone_active_locale');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE articles ADD FULLTEXT idx_articles_fulltext (title, subtitle, excerpt, body)');
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE articles DROP INDEX idx_articles_fulltext');
        }

        Schema::table('ad_placements', function (Blueprint $table) {
            $table->dropIndex('idx_ads_zone_active_locale');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('idx_articles_cat_locale_status_pub');
            $table->dropIndex('idx_articles_locale_status_views');
            $table->dropIndex('idx_articles_breaking');
            $table->dropIndex('idx_articles_type_locale_status');
        });
    }
};
