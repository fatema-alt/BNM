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

    public function test_bilingual_corporate_and_legal_pages_load(): void
    {
        $this->get('/about')->assertOk()->assertSee('আমাদের সম্পর্কে');
        $this->get('/contact')->assertOk()->assertSee('bangladeshnewsmedia365@gmail.com');
        $this->get('/privacy-policy')->assertOk()->assertSee('গোপনীয়তা নীতি');
        $this->get('/advertise')->assertOk()->assertSee('বিজ্ঞাপন');
        $this->get('/editorial-policy')->assertOk()->assertSee('সম্পাদকীয় নীতিমালা');
        $this->get('/corrections-policy')->assertOk()->assertSee('সংশোধনী নীতি');
        $this->get('/terms')->assertOk()->assertSee('নীতি ও শর্ত');

        $this->get('/en/about')->assertOk()->assertSee('About Us');
        $this->get('/en/contact')->assertOk()->assertSee('Contact Us');
        $this->get('/en/privacy-policy')->assertOk()->assertSee('Privacy Policy');
        $this->get('/en/advertise')->assertOk()->assertSee('Advertise With Us');
        $this->get('/en/editorial-policy')->assertOk()->assertSee('Editorial Policy');
        $this->get('/en/corrections-policy')->assertOk()->assertSee('Corrections Policy');
        $this->get('/en/terms')->assertOk()->assertSee('Terms');
    }

    public function test_admin_user_manager_allows_super_admin(): void
    {
        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
    }

    public function test_admin_user_manager_restricts_reporter(): void
    {
        $reporter = User::where('email', 'reporter@bangladeshnewsmedia.net')->firstOrFail();

        $this->actingAs($reporter)->get('/admin/users')->assertStatus(403);
    }

    public function test_onesignal_push_and_facebook_auto_share_work_with_encrypted_secrets(): void
    {
        \App\Models\AiNewsSetting::setValue('onesignal_enabled', '1');
        \App\Models\AiNewsSetting::setValue('onesignal_breaking_only', '0');
        \App\Models\AiNewsSetting::setValue('onesignal_app_id', 'test-onesignal-app-id');
        \App\Models\AiNewsSetting::setEncrypted('onesignal_rest_api_key', 'secret-onesignal-key');

        \App\Models\AiNewsSetting::setValue('fb_auto_share_enabled', '1');
        \App\Models\AiNewsSetting::setValue('fb_page_id', '1234567890');
        \App\Models\AiNewsSetting::setEncrypted('fb_page_access_token', 'secret-fb-token');

        $this->get('/')->assertOk()->assertSee('test-onesignal-app-id');

        \Illuminate\Support\Facades\Http::fake([
            'https://api.onesignal.com/*' => \Illuminate\Support\Facades\Http::response(['id' => 'os-1'], 200),
            'https://graph.facebook.com/*' => \Illuminate\Support\Facades\Http::response(['id' => 'fb-1'], 200),
        ]);

        $article = Article::published()->firstOrFail();

        $this->assertTrue(app(\App\Services\Distribution\OneSignalService::class)->sendArticleNotification($article));
        $this->assertTrue(app(\App\Services\Distribution\FacebookAutoShareService::class)->shareArticle($article));

        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        $this->actingAs($admin)->get('/admin/distribution-settings')->assertOk();
    }

    public function test_newsletter_subscription_stores_email(): void
    {
        $this->post('/newsletter/subscribe', [
            'email' => 'reader@example.com',
            'locale' => 'bn',
        ])->assertRedirect();

        $saved = json_decode((string) \App\Models\AiNewsSetting::getValue('newsletter_subscribers', '[]'), true);
        $this->assertContains('reader@example.com', $saved);
    }

    public function test_media_library_credits_reuse_and_admin_page_work(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        \Illuminate\Support\Facades\Storage::disk('public')->put('library/sample.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');

        $media = \App\Models\MediaItem::create([
            'title' => 'Narayanganj Bridge Photo',
            'file_path' => 'library/sample.svg',
            'alt_text' => 'View of bridge',
            'caption' => 'Bridge view',
            'credit_type' => 'Agency',
            'photographer' => 'BNM Partner Agency',
            'source' => 'Partner Wire',
            'license' => 'Licensed Agency',
        ]);

        app(\App\Services\Media\MediaProcessorService::class)->processMediaItem($media);

        $this->assertSame('ছবি: BNM Partner Agency', $media->formattedCredit('bn'));
        $this->assertSame('Photo: BNM Partner Agency', $media->formattedCredit('en'));

        $article = Article::published()->firstOrFail();
        $article->update([
            'media_item_id' => $media->id,
            'photo_credit_type' => 'Illustration',
        ]);

        $this->assertStringContainsString('/media/library/sample.svg', $article->fresh()->imageUrl());
        $this->assertSame('ছবি: BNM Partner Agency', $article->fresh()->photoCreditLine('bn'));

        $aiDraft = Article::create([
            'locale' => 'bn',
            'category_id' => $article->category_id,
            'author_id' => $article->author_id,
            'title' => 'এআই অলংকরণ পরীক্ষা',
            'body' => '<p>Test body</p>',
            'status' => 'published',
            'is_ai_generated' => true,
            'photo_credit_type' => 'Illustration',
        ]);

        $this->assertSame('অলংকরণ: এআই নিউজরুম', $aiDraft->photoCreditLine('bn'));
        $this->assertSame('Illustration: AI Newsroom', $aiDraft->photoCreditLine('en'));

        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        $this->actingAs($admin)->get('/admin/media-items')->assertOk();
        $this->actingAs($admin)->get('/admin/site-settings')->assertOk();
        $this->actingAs($admin)->get('/admin/static-pages')->assertOk();
    }

    public function test_site_settings_update_portal_branding(): void
    {
        \App\Support\SiteConfig::set('name_bn', 'কাস্টম নিউজ পোর্টাল');
        \App\Support\SiteConfig::set('tagline_bn', 'সবার আগে সঠিক সংবাদ');

        $this->get('/')
            ->assertOk()
            ->assertSee('কাস্টম নিউজ পোর্টাল')
            ->assertSee('সবার আগে সঠিক সংবাদ');
    }

    public function test_auto_schema_migrator_creates_stamp_and_is_idempotent(): void
    {
        $stamp = storage_path('framework/bnm_schema.hash');
        @unlink($stamp);

        app(\App\Services\System\AutoSchemaMigrator::class)->ensureUpToDate(force: true);

        $this->assertFileExists($stamp);
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('static_pages'));
        $this->assertGreaterThanOrEqual(7, \App\Models\StaticPage::count());
    }

    public function test_breaking_ticker_active_and_expired_rendering(): void
    {
        \App\Models\BreakingTicker::create([
            'locale' => 'bn',
            'title' => 'সক্রিয় ব্রেকিং সংবাদ',
            'is_active' => true,
            'expires_at' => now()->addHour(),
        ]);

        \App\Models\BreakingTicker::create([
            'locale' => 'bn',
            'title' => 'মেয়াদোত্তীর্ণ ব্রেকিং সংবাদ',
            'is_active' => true,
            'expires_at' => now()->subMinute(),
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('সক্রিয় ব্রেকিং সংবাদ')
            ->assertDontSee('মেয়াদোত্তীর্ণ ব্রেকিং সংবাদ');

        $admin = User::factory()->create(['role' => 'chief_editor']);
        $this->actingAs($admin)->get('/admin/breaking-tickers')->assertOk();
    }

    public function test_permission_matrix_and_audit_logs_pages(): void
    {
        $superAdmin = User::factory()->create(['role' => 'super_admin']);
        $reporter = User::factory()->create(['role' => 'reporter']);

        $this->assertTrue(\App\Support\PermissionMatrix::userCan('manage_users', $superAdmin));
        $this->assertFalse(\App\Support\PermissionMatrix::userCan('manage_users', $reporter));

        $this->actingAs($superAdmin)->get('/admin/role-permissions-matrix')->assertOk();
        $this->actingAs($superAdmin)->get('/admin/audit-logs')->assertOk();
        $this->actingAs($reporter)->get('/admin/role-permissions-matrix')->assertForbidden();
    }

    public function test_two_factor_enforcement_and_totp_verification(): void
    {
        $chiefEditor = User::factory()->create(['role' => 'chief_editor']);
        $secret = \App\Support\TotpHelper::generateSecret();
        $chiefEditor->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_enabled' => true,
            'two_factor_confirmed_at' => now(),
        ])->save();

        $this->actingAs($chiefEditor)
            ->withSession(['enforce_2fa_in_tests' => true])
            ->get('/admin')
            ->assertRedirect('/admin/two-factor-challenge');

        $code = \App\Support\TotpHelper::getCode($secret);
        $this->assertTrue(\App\Support\TotpHelper::verifyCode($secret, $code));

        $this->actingAs($chiefEditor)
            ->withSession(['enforce_2fa_in_tests' => true, 'admin_2fa_verified' => true])
            ->get('/admin')
            ->assertOk();
    }

    public function test_article_revisions_soft_delete_and_correction_note(): void
    {
        $category = \App\Models\Category::firstOrFail();
        $admin = User::factory()->create(['role' => 'chief_editor']);
        $this->actingAs($admin);

        $article = Article::create([
            'category_id' => $category->id,
            'author_id' => $admin->id,
            'locale' => 'bn',
            'title' => 'প্রথম শিরোনাম',
            'slug' => 'revision-test-' . uniqid(),
            'short_code' => 'rev' . substr(uniqid(), -5),
            'excerpt' => 'সারাংশ',
            'body' => '<p>মূল সংবাদ</p>',
            'status' => 'published',
            'published_at' => now(),
        ]);

        $article->update([
            'title' => 'সংশোধিত শিরোনাম',
            'correction_note' => 'তথ্য সংশোধন: সঠিক সংখ্যা ১০০ জন।',
        ]);

        $this->assertGreaterThanOrEqual(1, $article->revisions()->count());

        $this->get($article->localizedUrl())
            ->assertOk()
            ->assertSee('সংশোধিত শিরোনাম')
            ->assertSee('তথ্য সংশোধন: সঠিক সংখ্যা ১০০ জন।');

        $article->delete();
        $this->assertSoftDeleted('articles', ['id' => $article->id]);

        $article->restore();
        $this->assertNotSoftDeleted('articles', ['id' => $article->id]);
    }

    public function test_comment_moderation_and_explicit_off_switch(): void
    {
        $article = Article::where('status', 'published')->firstOrFail();
        $url = $article->localizedUrl();

        \App\Models\AiNewsSetting::setValue('comments_enabled', '0');

        $this->post('/comments', [
            'article_id' => $article->id,
            'author_name' => 'পাঠক',
            'body' => 'ভালো প্রতিবেদন',
            'locale' => 'bn',
        ])->assertForbidden();

        \App\Models\AiNewsSetting::setValue('comments_enabled', '1');

        $this->post('/comments', [
            'article_id' => $article->id,
            'author_name' => 'পাঠক',
            'body' => 'অনুমোদিত মন্তব্য পরীক্ষা',
            'locale' => 'bn',
        ])->assertRedirect();

        $comment = \App\Models\ArticleComment::where('article_id', $article->id)
            ->where('body', 'অনুমোদিত মন্তব্য পরীক্ষা')
            ->firstOrFail();
        $this->assertSame('pending', $comment->status);

        $this->get($url)
            ->assertOk()
            ->assertDontSee('অনুমোদিত মন্তব্য পরীক্ষা');

        $comment->update(['status' => 'approved', 'approved_at' => now()]);

        $this->get($url)
            ->assertOk()
            ->assertSee('অনুমোদিত মন্তব্য পরীক্ষা');

        $admin = User::factory()->create(['role' => 'chief_editor']);
        $this->actingAs($admin)->get('/admin/article-comments')->assertOk();
    }
}
