<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NewsPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);
    }

    public function test_bangla_and_english_homepages_render_successfully(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('বাংলাদেশ নিউজ মিডিয়া');

        $this->get('/en')
            ->assertOk()
            ->assertSee('Bangladesh News Media');
    }

    public function test_category_latest_tag_and_search_routes_work_in_both_locales(): void
    {
        $this->get('/narayanganj')->assertOk();
        $this->get('/en/narayanganj')->assertOk();
        $this->get('/latest')->assertOk();
        $this->get('/en/latest')->assertOk();
        $this->get('/tag/narayanganj')->assertOk();
        $this->get('/search?q=শীতলক্ষ্যা')->assertOk();
        $this->get('/en/search?q=Shitalakshya')->assertOk();
    }

    public function test_article_page_increments_views_and_links_translation(): void
    {
        $bnArticle = Article::published()->where('locale', 'bn')->firstOrFail();
        $initialViews = $bnArticle->views_count;

        $response = $this->get($bnArticle->localizedUrl());
        $response->assertOk()
            ->assertSee($bnArticle->title)
            ->assertSee('application/ld+json');

        $this->assertSame($initialViews + 1, $bnArticle->fresh()->views_count);

        $enTranslation = $bnArticle->linkedTranslation();
        $this->assertNotNull($enTranslation);
        $this->get($enTranslation->localizedUrl())
            ->assertOk()
            ->assertSee($enTranslation->title);
    }

    public function test_sitemaps_and_rss_feeds_return_valid_xml(): void
    {
        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8');

        $this->get('/news-sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('Bangladesh News Media');

        $this->get('/rss')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');

        $this->get('/en/rss')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/rss+xml; charset=UTF-8');
    }

    public function test_admin_can_access_newsroom_and_photocard_studio(): void
    {
        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();

        $this->actingAs($admin)
            ->get('/admin')
            ->assertOk();

        $this->actingAs($admin)
            ->get('/admin/photocard-studio')
            ->assertOk()
            ->assertSee('BNM Facebook Photocard Studio');
    }

    public function test_public_media_route_serves_ai_svg_images_and_blocks_traversal(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('ai-newsroom/test-img.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $this->get('/media/ai-newsroom/test-img.svg')
            ->assertOk()
            ->assertHeader('Content-Type', 'image/svg+xml');

        $this->get('/media/../.env')->assertStatus(403);
    }

    public function test_seo_adsense_settings_and_ads_txt_work(): void
    {
        \App\Models\AiNewsSetting::setValue('google_site_verification', 'test-verify-123');
        \App\Models\AiNewsSetting::setValue('adsense_client_id', 'ca-pub-9999999999999999');
        \App\Models\AiNewsSetting::setValue('ads_txt_content', 'google.com, pub-9999999999999999, DIRECT, f08c47fec0942fa0');

        $this->get('/')
            ->assertOk()
            ->assertSee('test-verify-123')
            ->assertSee('ca-pub-9999999999999999');

        $this->get('/ads.txt')
            ->assertOk()
            ->assertSee('pub-9999999999999999');

        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        $this->actingAs($admin)->get('/admin/site-seo-settings')->assertOk();
    }
}
