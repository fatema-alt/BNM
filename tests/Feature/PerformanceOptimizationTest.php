<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;

    protected User $author;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->category = Category::firstOrFail();
        $this->author = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        Cache::flush();
    }

    public function test_a_b_homepage_cache_works_and_separates_bangla_and_english_locales(): void
    {
        // First request warms portal:home:bn
        $this->get('/')->assertOk()->assertSee('বাংলাদেশ নিউজ মিডিয়া');
        $this->assertTrue(Cache::has('portal:home:bn'));
        $this->assertFalse(Cache::has('portal:home:en'));

        // Warm EN cache separately
        $this->get('/en')->assertOk()->assertSee('Bangladesh News Media');
        $this->assertTrue(Cache::has('portal:home:en'));

        // Warm request executes minimal DB queries
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/')->assertOk();
        $warmQueries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThanOrEqual(5, $warmQueries);
    }

    public function test_c_d_published_articles_are_cached_and_drafts_never_appear_in_public_cache(): void
    {
        $published = Article::published()->firstOrFail();
        $this->get($published->localizedUrl())->assertOk()->assertSee($published->title);
        $this->assertTrue(Cache::has("portal:article:{$published->short_code}"));

        $draft = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->author->id,
            'title' => 'Secret Unreleased Draft Story',
            'body' => '<p>Draft body.</p>',
            'status' => 'draft',
            'article_type' => 'standard',
        ]);

        $this->get($draft->localizedUrl())->assertNotFound();
        $this->assertNull(Cache::get("portal:article:{$draft->short_code}"));
        $this->get('/')->assertOk()->assertDontSee('Secret Unreleased Draft Story');
    }

    public function test_e_f_g_article_updates_scheduled_publishing_and_deletions_invalidate_caches(): void
    {
        $article = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->author->id,
            'title' => 'Original Cached Headline',
            'body' => '<p>Original body.</p>',
            'status' => 'published',
            'published_at' => now(),
            'article_type' => 'standard',
        ]);

        // Warm caches
        $this->get('/')->assertOk()->assertSee('Original Cached Headline');
        $this->get($article->localizedUrl())->assertOk()->assertSee('Original Cached Headline');

        // E: Update invalidates cache immediately
        $article->update(['title' => 'Updated Corrected Headline']);
        $this->get('/')->assertOk()->assertSee('Updated Corrected Headline');
        $this->get($article->localizedUrl())->assertOk()->assertSee('Updated Corrected Headline');

        // G: Soft-delete removes article from cached homepage and article route
        $url = $article->localizedUrl();
        $article->delete();
        $this->get('/')->assertOk()->assertDontSee('Updated Corrected Headline');
        $this->get($url)->assertNotFound();

        // F: Scheduled publishing invalidates homepage/article/RSS/sitemap caches
        $scheduled = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->author->id,
            'title' => 'Scheduled Cache Invalidation Story',
            'body' => '<p>Scheduled body.</p>',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
            'article_type' => 'standard',
        ]);

        $this->get('/')->assertOk()->assertDontSee('Scheduled Cache Invalidation Story');
        $this->artisan('articles:publish-scheduled')->assertExitCode(0);
        $this->get('/')->assertOk()->assertSee('Scheduled Cache Invalidation Story');
    }

    public function test_h_i_j_k_l_category_pagination_rss_sitemap_and_search_work_with_caching(): void
    {
        // H & K: Category caching & distinct pagination pages
        for ($i = 1; $i <= 18; $i++) {
            Article::create([
                'locale' => 'bn',
                'category_id' => $this->category->id,
                'author_id' => $this->author->id,
                'title' => "Paginated Story {$i}",
                'body' => '<p>Body.</p>',
                'status' => 'published',
                'published_at' => now()->subMinutes($i),
                'article_type' => 'standard',
            ]);
        }

        $p1 = $this->get("/{$this->category->slug}?page=1")->assertOk()->getContent();
        $p2 = $this->get("/{$this->category->slug}?page=2")->assertOk()->getContent();
        $this->assertNotSame($p1, $p2);

        // I & J: RSS and Sitemap caches populated
        $this->get('/rss')->assertOk();
        $this->assertTrue(Cache::has('portal:rss:bn'));

        $this->get('/sitemap.xml')->assertOk();
        $this->assertTrue(Cache::has('portal:sitemap'));

        $this->get('/news-sitemap.xml')->assertOk();
        $this->assertTrue(Cache::has('portal:news_sitemap'));

        // L: Search remains operational
        $this->get('/search?q=Paginated')->assertOk()->assertSee('Paginated Story 1');
    }
}
