<?php

namespace Tests\Feature;

use App\Models\AiNewsSetting;
use App\Models\BusinessPromoLead;
use App\Models\User;
use App\Support\PromoLandingConfig;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessPromoLandingTest extends TestCase
{
    use RefreshDatabase;

    public function test_bangla_and_english_promote_landing_pages_render_with_showcase_reels(): void
    {
        AiNewsSetting::setValue('meta_pixel_id', '998877665544');

        $bn = $this->get('/promote');
        $bn->assertOk()
            ->assertSee('ফ্রি বিজনেস প্রমোশন')
            ->assertSee('1510115857884716')
            ->assertSee('2461527587586979')
            ->assertSee('1539962211382386')
            ->assertSee('998877665544');

        $en = $this->get('/en/promote');
        $en->assertOk()
            ->assertSee('Free promotional video for your business')
            ->assertSee('1510115857884716')
            ->assertSee('2461527587586979')
            ->assertSee('1539962211382386');
    }

    public function test_calendar_excludes_friday_and_hides_booked_slots_from_next_user(): void
    {
        $tz = config('app.timezone', 'Asia/Dhaka') ?: 'Asia/Dhaka';
        $nextSaturday = Carbon::now($tz)->next(Carbon::SATURDAY)->toDateString();
        $nextFriday = Carbon::now($tz)->next(Carbon::FRIDAY)->toDateString();

        $availability = PromoLandingConfig::availability();
        $this->assertArrayHasKey($nextSaturday, $availability['slots_by_date']);
        $this->assertArrayNotHasKey($nextFriday, $availability['slots_by_date']);
        $this->assertSame(['09:00', '11:00', '13:00', '15:00', '17:00'], $availability['slots_by_date'][$nextSaturday]);

        // Book Saturday 11:00
        $response = $this->post('/promote/register', [
            'locale' => 'bn',
            'owner_name' => 'Tanvir Ahmed',
            'business_name' => 'Green Leaf Cafe',
            'phone' => '01711223344',
            'email' => 'OWNER@GREENLEAF.COM',
            'business_category' => 'restaurant_food',
            'district_city' => 'Dhaka',
            'booked_date' => $nextSaturday,
            'booked_time' => '11:00',
            'consent_marketing' => '1',
            'utm_source' => 'facebook',
            'utm_campaign' => 'promo_reel_q4',
            'fbclid' => 'fb_test_click_123',
        ]);

        $response->assertRedirect(route('bn.promote') . '#register');
        $response->assertSessionHas('promo_registered', true);

        $this->assertDatabaseHas('business_promo_leads', [
            'business_name' => 'Green Leaf Cafe',
            'email' => 'owner@greenleaf.com',
            'booked_time' => '11:00',
            'status' => 'new',
        ]);

        // Next user availability check must NOT include 11:00 on that Saturday
        $json = $this->getJson('/promote/availability')->assertOk()->json();
        $this->assertNotContains('11:00', $json['slots_by_date'][$nextSaturday]);
        $this->assertContains('09:00', $json['slots_by_date'][$nextSaturday]);

        // Attempting to book the same Saturday 11:00 slot again must fail validation
        $duplicate = $this->post('/promote/register', [
            'locale' => 'en',
            'owner_name' => 'Another Owner',
            'business_name' => 'Second Shop',
            'phone' => '01811223344',
            'business_category' => 'local_service',
            'district_city' => 'Dhaka',
            'booked_date' => $nextSaturday,
            'booked_time' => '11:00',
            'consent_marketing' => '1',
        ]);

        $duplicate->assertSessionHasErrors('booked_time');

        // Attempting to book on Friday must fail validation
        $fridayAttempt = $this->post('/promote/register', [
            'locale' => 'en',
            'owner_name' => 'Friday Owner',
            'business_name' => 'Friday Shop',
            'phone' => '01911223344',
            'business_category' => 'local_service',
            'district_city' => 'Dhaka',
            'booked_date' => $nextFriday,
            'booked_time' => '09:00',
            'consent_marketing' => '1',
        ]);

        $fridayAttempt->assertSessionHasErrors('booked_time');
    }

    public function test_dynamic_page_and_calendar_settings_apply_to_landing_page(): void
    {
        $page = PromoLandingConfig::defaultPage();
        $page['en']['hero_title'] = 'Custom Dynamic Headline From Admin';
        $page['showcase_reels'] = [
            [
                'url' => 'https://www.facebook.com/reel/987654321012345',
                'tag_bn' => 'নতুন ফিচার',
                'tag_en' => 'NEW FEATURE',
                'title_bn' => 'কাস্টম রিলস টেস্ট',
                'title_en' => 'Custom Admin Reel Title',
                'thumbnail_url' => '',
            ],
        ];
        AiNewsSetting::setValue(PromoLandingConfig::PAGE_SETTING_KEY, json_encode($page));

        $this->get('/en/promote')
            ->assertOk()
            ->assertSee('Custom Dynamic Headline From Admin')
            ->assertSee('Custom Admin Reel Title')
            ->assertSee('987654321012345');
    }

    public function test_honeypot_blocks_bot_submission_silently(): void
    {
        $response = $this->post('/promote/register', [
            'locale' => 'en',
            'company_fax' => 'bot-filled-value',
            'owner_name' => 'Spam Bot',
            'business_name' => 'Bot Corp',
            'phone' => '01700000000',
            'business_category' => 'local_service',
            'district_city' => 'Dhaka',
            'consent_marketing' => '1',
        ]);

        $response->assertRedirect(route('en.promote') . '#register');
        $this->assertSame(0, BusinessPromoLead::count());
    }

    public function test_super_admin_can_access_promo_leads_and_settings_pages(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->get('/admin/business-promo-leads')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/promo-landing-settings')
            ->assertOk();
    }
}
