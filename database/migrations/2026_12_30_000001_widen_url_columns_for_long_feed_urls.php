<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        try {
            Schema::table('ai_news_source_articles', function (Blueprint $table) {
                $table->dropIndex(['canonical_url']);
            });
        } catch (\Throwable) {
            // Index may already be absent on some installations.
        }

        Schema::table('ai_news_source_articles', function (Blueprint $table) {
            $table->text('source_url')->change();
            $table->text('canonical_url')->change();
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->text('canonical_url')->nullable()->change();
            $table->text('source_url')->nullable()->change();
            $table->text('featured_image')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('canonical_url')->nullable()->change();
            $table->string('source_url')->nullable()->change();
            $table->string('featured_image')->nullable()->change();
        });

        Schema::table('ai_news_source_articles', function (Blueprint $table) {
            $table->string('source_url')->change();
            $table->string('canonical_url')->index()->change();
        });
    }
};
