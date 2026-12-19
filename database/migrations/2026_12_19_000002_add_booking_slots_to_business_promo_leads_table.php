<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_promo_leads', function (Blueprint $table) {
            $table->date('booked_date')->nullable()->after('consent_marketing')->index();
            $table->string('booked_time', 10)->nullable()->after('booked_date');
        });
    }

    public function down(): void
    {
        Schema::table('business_promo_leads', function (Blueprint $table) {
            $table->dropIndex(['booked_date']);
            $table->dropColumn(['booked_date', 'booked_time']);
        });
    }
};
