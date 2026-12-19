<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('social_posts') || Schema::hasColumn('social_posts', 'provider_photo_id')) {
            return;
        }

        Schema::table('social_posts', function (Blueprint $table) {
            $table->string('provider_photo_id', 120)->nullable()->index()->after('provider_post_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('social_posts') || ! Schema::hasColumn('social_posts', 'provider_photo_id')) {
            return;
        }

        Schema::table('social_posts', function (Blueprint $table) {
            $table->dropColumn('provider_photo_id');
        });
    }
};
