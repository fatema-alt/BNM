<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_promo_leads', function (Blueprint $table) {
            $table->id();
            $table->string('owner_name', 120);
            $table->string('business_name', 160);
            $table->string('phone', 32)->index();
            $table->string('whatsapp_number', 32)->nullable();
            $table->string('email', 160)->nullable()->index();
            $table->string('business_category', 80)->index();
            $table->string('district_city', 80)->index();
            $table->string('monthly_revenue_range', 60)->nullable();
            $table->string('facebook_page_url', 500)->nullable();
            $table->string('website_url', 500)->nullable();
            $table->string('promotion_goal', 80)->nullable();
            $table->text('business_story')->nullable();
            $table->boolean('consent_marketing')->default(true);

            // Ad retargeting & attribution metadata
            $table->string('locale', 5)->default('bn');
            $table->string('utm_source', 120)->nullable()->index();
            $table->string('utm_medium', 120)->nullable();
            $table->string('utm_campaign', 160)->nullable()->index();
            $table->string('utm_content', 160)->nullable();
            $table->string('utm_term', 160)->nullable();
            $table->string('fbclid', 255)->nullable();
            $table->string('gclid', 255)->nullable();
            $table->string('referrer_url', 500)->nullable();
            $table->string('landing_url', 500)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();

            // CRM workflow status
            $table->string('status', 32)->default('new')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamp('contacted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_promo_leads');
    }
};
