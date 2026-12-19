<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('newsletter_deliveries') || Schema::hasColumn('newsletter_deliveries', 'idempotency_key')) {
            return;
        }

        Schema::table('newsletter_deliveries', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique()->after('provider_message_id');
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('newsletter_deliveries') || ! Schema::hasColumn('newsletter_deliveries', 'idempotency_key')) {
            return;
        }

        Schema::table('newsletter_deliveries', function (Blueprint $table) {
            $table->dropColumn('idempotency_key');
        });
    }
};
