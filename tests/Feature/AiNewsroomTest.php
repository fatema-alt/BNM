<?php

namespace Tests\Feature;

use App\Models\AiNewsAutomationRule;
use App\Models\AiNewsExceptionQueue;
use App\Models\AiNewsProviderConfig;
use App\Models\AiNewsSetting;
use App\Models\AiNewsSource;
use App\Models\AiNewsSourceArticle;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\AiNewsroom\AutonomousPipelineService;
use App\Services\AiNewsroom\Contracts\AiTextProviderInterface;
use App\Services\AiNewsroom\DuplicateDetectionService;
use App\Services\AiNewsroom\FeedParserService;
use App\Services\AiNewsroom\Providers\MockTextProvider;
use App\Services\AiNewsroom\SourceMonitorService;
use App\Services\AiNewsroom\UrlSecurityValidator;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AiNewsroomTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);
    }

    public function test_ssrf_validator_blocks_internal_and_private_urls(): void
    {
        $validator = app(UrlSecurityValidator::class);

        $this->assertFalse($validator->isSafeUrl('http://127.0.0.1/feed.xml'));
        $this->assertFalse($validator->isSafeUrl('http://localhost/admin'));
        $this->assertFalse($validator->isSafeUrl('http://169.254.169.254/latest/meta-data/'));
        $this->assertFalse($validator->isSafeUrl('http://10.0.0.5/rss'));
        $this->assertFalse($validator->isSafeUrl('http://192.168.1.10/rss'));
        $this->assertFalse($validator->isSafeUrl('ftp://example.com/feed.xml'));
        $this->assertTrue($validator->isSafeUrl('https://93.184.216.34/feed.xml'));

        $normalized = $validator->normalizeCanonicalUrl('https://Example.COM/news/story/?utm_source=fb&fbclid=123&id=42');
        $this->assertSame('https://example.com/news/story?id=42', $normalized);
    }

    public function test_rss_and_json_api_parsers_extract_sanitized_items(): void
    {
        $parser = app(FeedParserService::class);

        $rss = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<rss version="2.0">
  <channel>
    <item>
      <guid>item-101</guid>
      <title>New Civic Transit Upgrade &lt;script&gt;alert(1)&lt;/script&gt;</title>
      <link>https://93.184.216.34/news/transit?utm_medium=rss</link>
      <description>&lt;p&gt;Authorized summary for transit upgrade.&lt;/p&gt;</description>
      <pubDate>Mon, 07 Dec 2026 08:00:00 +0600</pubDate>
    </item>
  </channel>
</rss>
XML;

        $rssItems = $parser->parse($rss, 'rss');
        $this->assertCount(1, $rssItems);
        $this->assertSame('New Civic Transit Upgrade alert(1)', $rssItems[0]['original_headline']);
        $this->assertSame('https://93.184.216.34/news/transit', $rssItems[0]['canonical_url']);

        $json = json_encode([
            'articles' => [[
                'id' => 'api-202',
                'title' => 'Licensed API Economic Brief',
                'url' => 'https://93.184.216.34/economy/brief',
                'summary' => 'Export diversification gains momentum.',
            ]],
        ]);

        $apiItems = $parser->parse($json, 'news_api');
        $this->assertCount(1, $apiItems);
        $this->assertSame('api-202', $apiItems[0]['external_id']);
    }

    public function test_source_api_keys_are_stored_encrypted_and_admin_pages_load(): void
    {
        $source = AiNewsSource::create([
            'name' => 'Licensed Test Feed',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/rss.xml',
            'api_key' => 'super-secret-api-key-123',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
        ]);

        $rawDbValue = DB::table('ai_news_sources')->where('id', $source->id)->value('api_key');
        $this->assertNotSame('super-secret-api-key-123', $rawDbValue);
        $this->assertSame('super-secret-api-key-123', $source->fresh()->api_key);

        $admin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        $this->actingAs($admin)->get('/admin/ai-newsroom-dashboard')->assertOk();
        $this->actingAs($admin)->get('/admin/ai-news-sources')->assertOk();
        $this->actingAs($admin)->get('/admin/ai-news-exception-queue')->assertOk()->assertSee('Exception Queue');

        \Livewire\Livewire::actingAs($admin)
            ->test(\App\Filament\Resources\AiNewsSourceResource\Pages\ManageAiNewsSources::class)
            ->callAction('create', data: [
                'name' => 'Filament Modal Source',
                'source_type' => 'rss',
                'website_url' => 'https://93.184.216.34',
                'feed_url' => 'https://93.184.216.34/rss.xml',
                'permission_status' => 'public_domain',
                'reliability_rating' => 9,
                'language' => 'en',
                'target_language' => 'bn',
                'country' => 'BD',
                'scan_interval_minutes' => 15,
                'publishing_mode' => 'review_required',
                'writing_style' => 'professional_newspaper',
                'rate_limit_per_hour' => 20,
                'is_enabled' => true,
                'generate_images' => true,
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('ai_news_sources', ['name' => 'Filament Modal Source']);
    }

    public function test_insufficient_permission_source_holds_metadata_only_and_never_publishes(): void
    {
        $source = AiNewsSource::create([
            'name' => 'Unknown Rights Feed',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/feed.xml',
            'source_type' => 'rss',
            'permission_status' => 'unknown',
            'publishing_mode' => 'full_auto',
        ]);

        Http::fake([
            'https://93.184.216.34/feed.xml' => Http::response(
                '<rss version="2.0"><channel><item><guid>u1</guid><title>Protected Story Headline</title><link>https://93.184.216.34/p/1</link><description>Brief snippet.</description></item></channel></rss>',
                200
            ),
        ]);

        $initialArticles = Article::count();
        app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);

        $this->assertSame($initialArticles, Article::count());
        $this->assertDatabaseHas('ai_news_source_articles', [
            'source_id' => $source->id,
            'status' => 'metadata_only',
        ]);
        $this->assertDatabaseHas('ai_news_exception_queue', [
            'reason_code' => 'insufficient_rights',
            'status' => 'open',
        ]);
    }

    public function test_autonomous_pipeline_detects_writes_generates_image_maps_category_and_publishes(): void
    {
        Storage::fake('public');

        $sportsCategory = Category::where('slug', 'sports')->firstOrFail();
        AiNewsAutomationRule::create([
            'name' => 'Cricket Rule',
            'locale' => 'bn',
            'keywords' => ['cricket', 'ক্রিকেট'],
            'category_id' => $sportsCategory->id,
            'priority' => 1,
            'is_active' => true,
        ]);

        AiNewsProviderConfig::create([
            'name' => 'Mock Text',
            'capability' => 'text',
            'provider' => 'mock',
            'model' => 'mock-news-v1',
            'is_default' => true,
            'is_active' => true,
        ]);

        AiNewsProviderConfig::create([
            'name' => 'Mock Image',
            'capability' => 'image',
            'provider' => 'mock',
            'model' => 'mock-editorial-svg',
            'is_default' => true,
            'is_active' => true,
        ]);

        $source = AiNewsSource::create([
            'name' => 'Authorized Sports Wire',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/sports.xml',
            'source_type' => 'rss',
            'language' => 'en',
            'target_language' => 'bn',
            'permission_status' => 'authorized',
            'publishing_mode' => 'full_auto',
            'generate_images' => true,
        ]);

        Http::fake(fn () => Http::response(
            '<rss version="2.0"><channel><item><guid>sp-1</guid><title>Bangladesh Cricket Team Announces Mirpur Camp</title><link>https://93.184.216.34/sports/camp</link><description>Authorized sports release on Mirpur cricket camp.</description></item></channel></rss>',
            200
        ));

        $scan = app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);
        $this->assertSame('completed', $scan->status);
        $this->assertSame(1, $scan->new_items);

        $sourceArticle = AiNewsSourceArticle::where('source_id', $source->id)->firstOrFail();
        $this->assertSame('published', $sourceArticle->status);

        $published = $sourceArticle->publishedArticle;
        $this->assertNotNull($published);
        $this->assertTrue($published->is_ai_generated);
        $this->assertSame('published', $published->status);
        $this->assertSame($sportsCategory->id, $published->category_id);
        $this->assertNotEmpty($published->seo_title);
        $this->assertNotEmpty($published->meta_description);
        $this->assertNotEmpty($published->canonical_url);
        $this->assertNotEmpty($published->image_alt);
        $this->assertSame('Illustration', $published->photo_credit_type);
        $this->assertNotNull($published->mediaItem);
        $this->assertSame('Illustration', $published->mediaItem->credit_type);
        Storage::disk('public')->assertExists($published->featured_image);

        // Second scan of same feed must detect duplicate and create 0 new articles
        $secondScan = app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);
        $this->assertSame('completed', $secondScan->status, (string) $secondScan->error_message);
        $this->assertSame(0, $secondScan->new_items);
        $this->assertSame(1, $secondScan->duplicates_skipped);
    }

    public function test_contradictory_facts_are_held_in_exception_queue_without_publishing(): void
    {
        $this->app->bind(MockTextProvider::class, function () {
            return new class extends MockTextProvider implements AiTextProviderInterface {
                public function generateJson(string $systemPrompt, string $userPrompt, AiNewsProviderConfig $config): array
                {
                    return [
                        'content' => json_encode([
                            'main_event' => 'Conflicting report',
                            'confirmed_facts' => [],
                            'unverified_claims' => ['Unverified casualty figure'],
                            'contradictions' => ['Two official statements disagree on key figure'],
                            'is_high_impact' => true,
                            'verification_status' => 'contradictory',
                            'verification_notes' => 'Sources contradict each other.',
                        ]),
                        'input_tokens' => 100,
                        'output_tokens' => 100,
                        'cost_usd' => 0.0001,
                        'model' => 'mock-contradict',
                    ];
                }
            };
        });

        $source = AiNewsSource::create([
            'name' => 'Authorized Wire',
            'website_url' => 'https://93.184.216.34',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
            'publishing_mode' => 'full_auto',
        ]);

        $sourceArticle = AiNewsSourceArticle::create([
            'source_id' => $source->id,
            'source_url' => 'https://93.184.216.34/conflict',
            'canonical_url' => 'https://93.184.216.34/conflict',
            'canonical_url_hash' => hash('sha256', 'https://93.184.216.34/conflict'),
            'original_headline' => 'Conflicting Report on Highway Incident',
            'headline_hash' => hash('sha256', 'conflicting report on highway incident'),
            'content_fingerprint' => hash('sha256', 'conflict'),
            'permitted_excerpt' => 'Conflicting claims.',
            'status' => 'queued',
        ]);

        $beforeCount = Article::count();
        app(AutonomousPipelineService::class)->process($sourceArticle);

        $this->assertSame($beforeCount, Article::count());
        $this->assertSame('exception', $sourceArticle->fresh()->status);
        $this->assertDatabaseHas('ai_news_exception_queue', [
            'source_article_id' => $sourceArticle->id,
            'reason_code' => 'contradiction',
            'status' => 'open',
        ]);
    }

    public function test_unavailable_source_handles_errors_gracefully_and_tracks_failures(): void
    {
        $source = AiNewsSource::create([
            'name' => 'Down Source',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/down.xml',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
            'consecutive_failures' => 2,
        ]);

        Http::fake([
            'https://93.184.216.34/down.xml' => Http::response('Server Error', 500),
        ]);

        $scan = app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);

        $this->assertSame('failed', $scan->status);
        $this->assertSame(3, $source->fresh()->consecutive_failures);
        $this->assertNotNull($source->fresh()->last_error);
    }

    public function test_duplicate_detection_groups_similar_headlines_across_sources(): void
    {
        $dupService = app(DuplicateDetectionService::class);
        $sourceA = AiNewsSource::create([
            'name' => 'Source A',
            'website_url' => 'https://93.184.216.34',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
        ]);
        $sourceB = AiNewsSource::create([
            'name' => 'Source B',
            'website_url' => 'https://93.184.216.35',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
        ]);

        $itemA = [
            'external_id' => 'a1',
            'source_url' => 'https://93.184.216.34/story-1',
            'canonical_url' => 'https://93.184.216.34/story-1',
            'canonical_url_hash' => hash('sha256', 'https://93.184.216.34/story-1'),
            'original_headline' => 'Narayanganj River Port Terminal Modernization Project Approved Today',
            'headline_hash' => hash('sha256', 'a'),
            'content_fingerprint' => hash('sha256', 'fa'),
            'permitted_excerpt' => 'Details',
        ];

        $resA = $dupService->evaluate($sourceA->id, $itemA);
        $this->assertFalse($resA['is_duplicate']);

        AiNewsSourceArticle::create([
            'source_id' => $sourceA->id,
            'ai_news_event_id' => $resA['event']->id,
            'external_id' => 'a1',
            'source_url' => $itemA['source_url'],
            'canonical_url' => $itemA['canonical_url'],
            'canonical_url_hash' => $itemA['canonical_url_hash'],
            'original_headline' => $itemA['original_headline'],
            'headline_hash' => $itemA['headline_hash'],
            'content_fingerprint' => $itemA['content_fingerprint'],
            'status' => 'queued',
        ]);

        $itemB = [
            'external_id' => 'b1',
            'source_url' => 'https://93.184.216.35/other-url',
            'canonical_url' => 'https://93.184.216.35/other-url',
            'canonical_url_hash' => hash('sha256', 'https://93.184.216.35/other-url'),
            'original_headline' => 'Narayanganj River Port Terminal Modernization Project Approved',
            'headline_hash' => hash('sha256', 'b'),
            'content_fingerprint' => hash('sha256', 'fb'),
            'permitted_excerpt' => 'Details',
        ];

        $resB = $dupService->evaluate($sourceB->id, $itemB);
        $this->assertTrue($resB['is_duplicate']);
        $this->assertSame('headline_similarity_event_match', $resB['reason']);
        $this->assertSame(2, $resA['event']->fresh()->source_count);
    }

    public function test_master_toggle_pauses_scanning_and_pipeline_when_turned_off(): void
    {
        $source = AiNewsSource::create([
            'name' => 'Toggle Test Source',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/feed.xml',
            'source_type' => 'rss',
            'permission_status' => 'authorized',
        ]);

        AiNewsSetting::setEnabled(false);
        $this->assertFalse(AiNewsSetting::isEnabled());

        $scan = app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);
        $this->assertSame('paused', $scan->status);
        $this->assertSame(0, $scan->new_items);

        AiNewsSetting::setEnabled(true);
        $this->assertTrue(AiNewsSetting::isEnabled());
    }

    public function test_newsdata_and_gnews_apis_and_direct_feed_publish_bangla_and_english_articles(): void
    {
        Storage::fake('public');

        $banglaSource = AiNewsSource::create([
            'name' => 'NewsData.io Free API (বাংলা)',
            'website_url' => 'https://newsdata.io',
            'api_endpoint' => 'https://93.184.216.34/api/1/latest?country=bd&language=bn&apikey={API_KEY}',
            'api_key' => 'free-newsdata-key',
            'source_type' => 'news_api',
            'language' => 'bn',
            'target_language' => 'bn',
            'country' => 'BD',
            'permission_status' => 'licensed',
            'publishing_mode' => 'full_auto',
            'writing_style' => 'direct_feed',
        ]);

        $englishSource = AiNewsSource::create([
            'name' => 'GNews.io Free API (English)',
            'website_url' => 'https://gnews.io',
            'api_endpoint' => 'https://93.184.216.34/api/v4/top-headlines?lang=en&country=bd&apikey={API_KEY}',
            'api_key' => 'free-gnews-key',
            'source_type' => 'news_api',
            'language' => 'en',
            'target_language' => 'en',
            'country' => 'BD',
            'permission_status' => 'licensed',
            'publishing_mode' => 'full_auto',
            'writing_style' => 'direct_feed',
        ]);

        Http::fake([
            'https://93.184.216.34/api/1/latest*' => Http::response(json_encode([
                'status' => 'success',
                'results' => [[
                    'article_id' => 'nd-bn-1',
                    'title' => 'ঢাকায় নতুন মেট্রোরেল স্টেশন চালু হয়েছে',
                    'link' => 'https://93.184.216.34/bn/metro-update',
                    'description' => 'যাত্রীদের সুবিধার্থে নতুন স্টেশনটি আজ থেকে উন্মুক্ত করা হয়েছে।',
                    'content' => 'রাজধানী ঢাকায় গণপরিবহন ব্যবস্থায় নতুন মাত্রা যোগ হলো।',
                    'pubDate' => '2026-12-30 09:00:00',
                    'image_url' => 'https://93.184.216.34/images/metro.jpg',
                    'source_name' => 'Dhaka Post',
                    'creator' => ['Staff Reporter'],
                    'category' => ['bangladesh'],
                ]],
            ]), 200),
            'https://93.184.216.34/api/v4/top-headlines*' => Http::response(json_encode([
                'totalArticles' => 1,
                'articles' => [[
                    'title' => 'Bangladesh Export Growth Reaches New Quarterly High',
                    'description' => 'Apparel and tech exports led steady growth in the latest quarter.',
                    'content' => 'Export earnings rose across major European and North American markets.',
                    'url' => 'https://93.184.216.34/en/export-growth',
                    'image' => 'https://93.184.216.34/images/export.jpg',
                    'publishedAt' => '2026-12-30T08:30:00Z',
                    'source' => ['name' => 'Daily Star', 'url' => 'https://93.184.216.34'],
                ]],
            ]), 200),
        ]);

        $bnScan = app(SourceMonitorService::class)->scanSource($banglaSource, dispatchInline: true);
        $this->assertSame('completed', $bnScan->status, (string) $bnScan->error_message);
        $this->assertSame(1, $bnScan->new_items);

        $enScan = app(SourceMonitorService::class)->scanSource($englishSource, dispatchInline: true);
        $this->assertSame('completed', $enScan->status, (string) $enScan->error_message);
        $this->assertSame(1, $enScan->new_items);

        $bnArticle = Article::where('locale', 'bn')->where('title', 'ঢাকায় নতুন মেট্রোরেল স্টেশন চালু হয়েছে')->first();
        $this->assertNotNull($bnArticle);
        $this->assertFalse($bnArticle->is_ai_generated);
        $this->assertSame('published', $bnArticle->status);
        $this->assertSame('https://93.184.216.34/images/metro.jpg', $bnArticle->featured_image);

        $enArticle = Article::where('locale', 'en')->where('title', 'Bangladesh Export Growth Reaches New Quarterly High')->first();
        $this->assertNotNull($enArticle);
        $this->assertFalse($enArticle->is_ai_generated);
        $this->assertSame('published', $enArticle->status);
        $this->assertSame('https://93.184.216.34/images/export.jpg', $enArticle->featured_image);
    }

    public function test_free_news_preset_service_installs_bangla_and_english_sources_idempotently(): void
    {
        $service = app(\App\Services\AiNewsroom\FreeNewsPresetService::class);
        $first = $service->installPresets();
        $this->assertGreaterThanOrEqual(8, $first['created']);
        $this->assertSame(0, $first['existing']);

        $second = $service->installPresets();
        $this->assertSame(0, $second['created']);
        $this->assertSame($first['created'], $second['existing']);

        $this->assertTrue(AiNewsSource::where('language', 'bn')->where('is_enabled', true)->exists());
        $this->assertTrue(AiNewsSource::where('language', 'en')->where('is_enabled', true)->exists());
    }

    public function test_sports_only_mode_filters_non_sports_news_and_configures_sports_sources(): void
    {
        $presets = app(\App\Services\AiNewsroom\FreeNewsPresetService::class);
        $presets->installPresets();
        $presets->configureSportsOnly();

        $this->assertTrue(AiNewsSetting::isSportsOnly());
        $this->assertDatabaseHas('ai_news_sources', [
            'name' => 'BBC Sport (English)',
            'feed_url' => 'https://feeds.bbci.co.uk/sport/rss.xml',
        ]);
        $this->assertDatabaseHas('ai_news_sources', [
            'name' => 'NewsData.io Free API (বাংলা)',
            'api_endpoint' => 'https://newsdata.io/api/1/latest?country=bd&language=bn&category=sports',
        ]);

        $source = AiNewsSource::create([
            'name' => 'Mixed Feed Test',
            'website_url' => 'https://93.184.216.34',
            'feed_url' => 'https://93.184.216.34/mixed.xml',
            'source_type' => 'rss',
            'language' => 'bn',
            'target_language' => 'bn',
            'permission_status' => 'authorized',
            'publishing_mode' => 'full_auto',
            'writing_style' => 'direct_feed',
            'generate_images' => true,
        ]);

        Http::fake([
            'https://93.184.216.34/mixed.xml' => Http::response(
                '<rss version="2.0"><channel>' .
                '<item><guid>s1</guid><title>সাকিবের সেঞ্চুরিতে বিপিএলে জিতল দল</title><link>https://93.184.216.34/s1</link><description>ক্রিকেট ম্যাচের বিবরণ।</description><enclosure url="https://93.184.216.34/c1.jpg" type="image/jpeg"/></item>' .
                '<item><guid>p1</guid><title>নতুন কর নীতিমালা ঘোষণা করলো অর্থ মন্ত্রণালয়</title><link>https://93.184.216.34/p1</link><description>বাজেট ও রাজস্ব সংক্রান্ত খবর।</description><enclosure url="https://93.184.216.34/p1.jpg" type="image/jpeg"/></item>' .
                '</channel></rss>',
                200
            ),
        ]);

        $beforeArticles = Article::count();
        $scan = app(SourceMonitorService::class)->scanSource($source, dispatchInline: true);

        $this->assertSame('completed', $scan->status);
        $this->assertSame(2, $scan->items_found);
        $this->assertSame(1, $scan->new_items);
        $this->assertSame($beforeArticles + 1, Article::count());
        $this->assertDatabaseHas('articles', ['title' => 'সাকিবের সেঞ্চুরিতে বিপিএলে জিতল দল']);
        $this->assertDatabaseMissing('articles', ['title' => 'নতুন কর নীতিমালা ঘোষণা করলো অর্থ মন্ত্রণালয়']);
    }
}
