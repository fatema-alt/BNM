<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('newsletter_deliveries') && ! Schema::hasColumn('newsletter_deliveries', 'rfc_message_id')) {
            Schema::table('newsletter_deliveries', function (Blueprint $table) {
                $table->string('rfc_message_id', 180)->nullable()->index()->after('provider');
            });
        }

        if (! Schema::hasTable('newsletter_webhook_events')) {
            Schema::create('newsletter_webhook_events', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 40)->default('bnm');
                $table->string('event_key', 128)->unique();
                $table->string('event_type', 30);
                $table->unsignedBigInteger('delivery_id')->nullable()->index();
                $table->timestamp('processed_at')->useCurrent();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletter_webhook_events');

        if (Schema::hasTable('newsletter_deliveries') && Schema::hasColumn('newsletter_deliveries', 'rfc_message_id')) {
            Schema::table('newsletter_deliveries', function (Blueprint $table) {
                $table->dropColumn('rfc_message_id');
            });
        }
    }
};
