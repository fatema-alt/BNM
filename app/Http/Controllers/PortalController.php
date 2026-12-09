<?php

namespace App\Http\Controllers;

use App\Models\AdPlacement;
use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ArticleViewStat;
use App\Models\BreakingTicker;
use App\Models\Category;
use App\Models\HomepageSlot;
use App\Models\LiveBlog;
use App\Models\NewsletterSubscriber;
use App\Models\Poll;
use App\Models\PollOption;
use App\Models\PollVote;
use App\Models\Tag;
use App\Models\Topic;
use App\Models\VideoReel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    public function home(Request $request): View
    {
        $locale = $this->resolveLocale($request);

        $slots = HomepageSlot::with(['article.category', 'article.author'])
            ->active()
            ->where('locale', $locale)
            ->orderBy('position')
            ->get()
            ->filter(fn (HomepageSlot $slot) => $slot->article && $slot->article->status === 'published')
            ->groupBy('slot_group');

        $latestPool = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->latest('published_at')
            ->limit(24)
            ->get();

        $usedIds = collect();

        $heroLead = $slots->get('hero_lead')?->first()?->article
            ?? $latestPool->first();
        if ($heroLead) {
            $usedIds->push($heroLead->id);
        }

        $heroLeft = $this->pickArticles($slots->get('hero_left'), $latestPool, $usedIds, 3);
        $heroSub = $this->pickArticles($slots->get('hero_sub'), $latestPool, $usedIds, 4);
        $opinionRail = $this->pickArticles($slots->get('opinion_rail'), $latestPool, $usedIds, 3);

        $videoTeasers = $this->pickArticles(
            $slots->get('video_top'),
            Article::with(['category', 'author'])
                ->published()
                ->forLocale($locale)
                ->whereIn('article_type', ['video', 'reel'])
                ->latest('published_at')
                ->limit(6)
                ->get(),
            collect(),
            3
        );

        $reelsAndVideos = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->whereIn('article_type', ['video', 'reel'])
            ->latest('published_at')
            ->limit(6)
            ->get();

        $breakingStories = Article::with('category')
            ->published()
            ->forLocale($locale)
            ->where('is_breaking', true)
            ->latest('published_at')
            ->limit(5)
            ->get();

        $tickerRecords = Schema::hasTable('breaking_tickers')
            ? BreakingTicker::with('article.category')
                ->active()
                ->where('locale', $locale)
                ->orderBy('sort_order')
                ->limit(10)
                ->get()
            : collect();

        $breakingItems = $tickerRecords->toBase()->map(fn (BreakingTicker $ticker) => [
            'title' => $ticker->title,
            'url' => $ticker->targetUrl(),
        ])->merge(
            $breakingStories->toBase()->map(fn (Article $story) => [
                'title' => $story->title,
                'url' => $story->localizedUrl(),
            ])
        )->unique('title')->take(8);

        $trendingTags = Tag::where('is_trending', true)->limit(8)->get();

        $verticalSlugs = ['narayanganj', 'bangladesh', 'knowledge', 'sports', 'entertainment', 'business', 'world'];
        $verticalSections = Category::whereIn('slug', $verticalSlugs)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(function (Category $category) use ($locale) {
                $category->setRelation(
                    'articles',
                    Article::with(['category', 'author'])
                        ->published()
                        ->forLocale($locale)
                        ->where('category_id', $category->id)
                        ->latest('published_at')
                        ->limit(4)
                        ->get()
                );

                return $category;
            })
            ->filter(fn (Category $category) => $category->articles->isNotEmpty());

        $mostRead = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->orderByDesc('views_count')
            ->limit(6)
            ->get();

        $mostDiscussed = Schema::hasTable('article_comments')
            ? Article::with(['category', 'author'])
                ->withCount(['comments as approved_comments_count' => fn ($q) => $q->where('status', 'approved')])
                ->published()
                ->forLocale($locale)
                ->orderByDesc('approved_comments_count')
                ->orderByDesc('views_count')
                ->limit(6)
                ->get()
            : $mostRead;

        $videoReels = Schema::hasTable('video_reels')
            ? VideoReel::where('locale', $locale)->where('show_on_homepage', true)->orderBy('sort_order')->limit(6)->get()
            : collect();

        $activePoll = Schema::hasTable('polls')
            ? Poll::with('options')->active()->where('locale', $locale)->latest()->first()
            : null;

        $activeLiveBlog = Schema::hasTable('live_blogs')
            ? LiveBlog::where('locale', $locale)->where('is_live', true)->latest('started_at')->first()
            : null;

        return view('portal.home', [
            'locale' => $locale,
            'switchUrl' => $locale === 'bn' ? route('en.home') : route('bn.home'),
            'heroLead' => $heroLead,
            'heroLeft' => $heroLeft,
            'heroSub' => $heroSub,
            'opinionRail' => $opinionRail,
            'videoTeasers' => $videoTeasers,
            'reelsAndVideos' => $reelsAndVideos,
            'videoReels' => $videoReels,
            'mostRead' => $mostRead,
            'mostDiscussed' => $mostDiscussed,
            'activePoll' => $activePoll,
            'activeLiveBlog' => $activeLiveBlog,
            'breakingItems' => $breakingItems,
            'trendingTags' => $trendingTags,
            'verticalSections' => $verticalSections,
            'headerAd' => AdPlacement::activeForZone('header_banner', $locale)->latest()->first(),
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function latest(Request $request): View
    {
        $locale = $this->resolveLocale($request);

        $articles = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->latest('published_at')
            ->paginate(16);

        return view('portal.archive', [
            'locale' => $locale,
            'switchUrl' => $locale === 'bn' ? route('en.latest') : route('bn.latest'),
            'pageTitle' => $locale === 'bn' ? 'সর্বশেষ সংবাদ' : 'Latest News',
            'pageSubtitle' => $locale === 'bn' ? 'বাংলাদেশ নিউজ মিডিয়ার সর্বশেষ প্রকাশিত সব খবর' : 'Latest published stories from Bangladesh News Media',
            'articles' => $articles,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function category(Request $request, string $categorySlug): View
    {
        $locale = $this->resolveLocale($request);
        $category = Category::where('slug', $categorySlug)->where('is_active', true)->firstOrFail();

        $articles = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->where('category_id', $category->id)
            ->latest('published_at')
            ->paginate(16);

        $switchUrl = $locale === 'bn'
            ? route('en.category', ['category' => $category->slug])
            : route('bn.category', ['category' => $category->slug]);

        return view('portal.archive', [
            'locale' => $locale,
            'switchUrl' => $switchUrl,
            'activeCategory' => $category,
            'pageTitle' => $category->label($locale),
            'pageSubtitle' => $locale === 'bn'
                ? "{$category->name_bn} বিভাগের সব সাম্প্রতিক সংবাদ ও প্রতিবেদন"
                : "All recent stories and reports in {$category->name_en}",
            'articles' => $articles,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function tag(Request $request, string $tagSlug): View
    {
        $locale = $this->resolveLocale($request);
        $tag = Tag::where('slug', $tagSlug)->firstOrFail();

        $articles = $tag->articles()
            ->with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->latest('published_at')
            ->paginate(16);

        $switchUrl = $locale === 'bn'
            ? route('en.tag', ['tag' => $tag->slug])
            : route('bn.tag', ['tag' => $tag->slug]);

        return view('portal.archive', [
            'locale' => $locale,
            'switchUrl' => $switchUrl,
            'pageTitle' => '#' . $tag->label($locale),
            'pageSubtitle' => $locale === 'bn'
                ? "{$tag->name_bn} বিষয়ক সব সংবাদ"
                : "All stories tagged {$tag->name_en}",
            'articles' => $articles,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function search(Request $request): View
    {
        $locale = $this->resolveLocale($request);
        $query = trim((string) $request->query('q', ''));

        $articles = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->when($query !== '', function ($builder) use ($query) {
                $builder->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('subtitle', 'like', "%{$query}%")
                        ->orWhere('excerpt', 'like', "%{$query}%")
                        ->orWhere('body', 'like', "%{$query}%");
                });
            })
            ->latest('published_at')
            ->paginate(16)
            ->withQueryString();

        $switchUrl = $locale === 'bn'
            ? route('en.search', ['q' => $query])
            : route('bn.search', ['q' => $query]);

        return view('portal.archive', [
            'locale' => $locale,
            'switchUrl' => $switchUrl,
            'searchQuery' => $query,
            'pageTitle' => $locale === 'bn' ? 'অনুসন্ধান' : 'Search',
            'pageSubtitle' => $query !== ''
                ? ($locale === 'bn' ? "“{$query}” এর ফলাফল" : "Search results for “{$query}”")
                : ($locale === 'bn' ? 'কীওয়ার্ড লিখে সংবাদ খুঁজুন' : 'Enter a keyword to search stories'),
            'articles' => $articles,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function article(Request $request, string $categorySlug, string $shortCode): View
    {
        $locale = $this->resolveLocale($request);

        $article = Article::with(['category', 'author', 'tags'])
            ->published()
            ->where('short_code', $shortCode)
            ->firstOrFail();

        if ($article->locale !== $locale) {
            $locale = $article->locale;
        }

        // Increment view counter safely (in production VPS, swap to Redis INCR + scheduled flush).
        $article->increment('views_count');

        if (Schema::hasTable('article_view_stats')) {
            $source = $this->detectTrafficSource($request);
            $stat = ArticleViewStat::firstOrCreate(
                [
                    'article_id' => $article->id,
                    'view_date' => now()->toDateString(),
                    'source' => $source,
                ],
                [
                    'category_id' => $article->category_id,
                    'views' => 0,
                ]
            );
            $stat->increment('views');
        }

        $translation = $article->linkedTranslation();
        $switchUrl = $translation
            ? $translation->localizedUrl()
            : ($locale === 'bn' ? route('en.home') : route('bn.home'));

        $related = Article::with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->where('id', '!=', $article->id)
            ->where('category_id', $article->category_id)
            ->latest('published_at')
            ->limit(4)
            ->get();

        $sidebarStories = Article::with('category')
            ->published()
            ->forLocale($locale)
            ->where('id', '!=', $article->id)
            ->latest('published_at')
            ->limit(5)
            ->get();

        $commentsEnabled = AiNewsSetting::getValue('comments_enabled', '0') === '1';
        $approvedComments = ($commentsEnabled && Schema::hasTable('article_comments'))
            ? $article->comments()->where('status', 'approved')->limit(50)->get()
            : collect();

        return view('portal.article', [
            'locale' => $locale,
            'article' => $article,
            'translation' => $translation,
            'switchUrl' => $switchUrl,
            'related' => $related,
            'sidebarStories' => $sidebarStories,
            'commentsEnabled' => $commentsEnabled,
            'approvedComments' => $approvedComments,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'inArticleAd' => AdPlacement::activeForZone('in_article', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    protected function resolveLocale(Request $request): string
    {
        return $request->route()?->defaults['locale'] ?? ($request->is('en', 'en/*') ? 'en' : \App\Support\SiteConfig::defaultLocale());
    }

    protected function navCategories(): Collection
    {
        return Category::where('is_active', true)
            ->where('show_in_nav', true)
            ->orderBy('sort_order')
            ->get();
    }

    protected function allCategories(): Collection
    {
        return Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get();
    }

    protected function pickArticles(?Collection $slotItems, Collection $fallbackPool, Collection $usedIds, int $limit): Collection
    {
        $picked = collect();

        if ($slotItems) {
            foreach ($slotItems as $slot) {
                if ($slot->article && ! $usedIds->contains($slot->article->id)) {
                    $picked->push($slot->article);
                    $usedIds->push($slot->article->id);
                }
                if ($picked->count() >= $limit) {
                    return $picked;
                }
            }
        }

        foreach ($fallbackPool as $candidate) {
            if (! $usedIds->contains($candidate->id)) {
                $picked->push($candidate);
                $usedIds->push($candidate->id);
            }
            if ($picked->count() >= $limit) {
                break;
            }
        }

        return $picked;
    }

    public function subscribeNewsletter(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:180'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        $email = strtolower(trim($data['email']));
        $locale = $data['locale'] ?? 'bn';

        if (Schema::hasTable('newsletter_subscribers')) {
            NewsletterSubscriber::firstOrCreate(
                ['email' => $email],
                ['locale' => $locale, 'status' => 'active', 'subscribed_at' => now()]
            );
        }

        $existing = json_decode((string) AiNewsSetting::getValue('newsletter_subscribers', '[]'), true);
        if (! is_array($existing)) {
            $existing = [];
        }

        if (! in_array($email, $existing, true)) {
            $existing[] = $email;
            AiNewsSetting::setValue('newsletter_subscribers', json_encode($existing));
        }

        $message = $locale === 'en'
            ? 'Subscribed! You will receive our daily top stories.'
            : 'সাবস্ক্রাইব সম্পন্ন হয়েছে! প্রতিদিন সেরা খবর আপনার ইমেইলে পৌঁছে যাবে।';

        return back()->with('newsletter_success', $message);
    }

    public function storeComment(Request $request): RedirectResponse
    {
        if (AiNewsSetting::getValue('comments_enabled', '0') !== '1') {
            abort(403, 'Comments are currently disabled.');
        }

        $data = $request->validate([
            'article_id' => ['required', 'exists:articles,id'],
            'author_name' => ['required', 'string', 'max:100'],
            'author_email' => ['nullable', 'email', 'max:150'],
            'body' => ['required', 'string', 'min:3', 'max:1000'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        ArticleComment::create([
            'article_id' => $data['article_id'],
            'author_name' => strip_tags($data['author_name']),
            'author_email' => $data['author_email'] ?? null,
            'body' => strip_tags($data['body']),
            'status' => 'pending',
            'ip_address' => $request->ip(),
        ]);

        $msg = ($data['locale'] ?? 'bn') === 'en'
            ? 'Thank you! Your comment is awaiting moderation.'
            : 'ধন্যবাদ! আপনার মন্তব্যটি অনুমোদনের জন্য অপেক্ষমাণ রয়েছে।';

        return back()->with('comment_success', $msg);
    }

    public function votePoll(Request $request, Poll $poll): RedirectResponse
    {
        $data = $request->validate([
            'poll_option_id' => ['required', 'exists:poll_options,id'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        $option = PollOption::where('id', $data['poll_option_id'])->where('poll_id', $poll->id)->firstOrFail();
        $ipHash = hash('sha256', ($request->ip() ?? '127.0.0.1') . '|' . $poll->id);

        if (! PollVote::where('poll_id', $poll->id)->where('ip_hash', $ipHash)->exists()) {
            DB::transaction(function () use ($poll, $option, $ipHash) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $option->id,
                    'ip_hash' => $ipHash,
                ]);
                $option->increment('votes_count');
            });
        }

        $msg = ($data['locale'] ?? $poll->locale) === 'en' ? 'Your vote has been recorded!' : 'আপনার ভোট গৃহীত হয়েছে!';

        return back()->with('poll_success', $msg);
    }

    public function liveBlog(Request $request, string $slug): View
    {
        $locale = $this->resolveLocale($request);
        $liveBlog = LiveBlog::with(['entries.author'])->where('slug', $slug)->firstOrFail();
        $switchUrl = $locale === 'bn'
            ? route('en.live.show', ['slug' => $liveBlog->slug])
            : route('bn.live.show', ['slug' => $liveBlog->slug]);

        return view('portal.live-blog', [
            'locale' => $locale,
            'switchUrl' => $switchUrl,
            'liveBlog' => $liveBlog,
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function topic(Request $request, string $slug): View
    {
        $locale = $this->resolveLocale($request);
        $topic = Topic::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $articles = $topic->articles()
            ->with(['category', 'author'])
            ->published()
            ->forLocale($locale)
            ->latest('published_at')
            ->paginate(16);

        $switchUrl = $locale === 'bn'
            ? route('en.topic.show', ['slug' => $topic->slug])
            : route('bn.topic.show', ['slug' => $topic->slug]);

        return view('portal.topic', [
            'locale' => $locale,
            'switchUrl' => $switchUrl,
            'topic' => $topic,
            'articles' => $articles,
            'sidebarAd' => AdPlacement::activeForZone('sidebar_top', $locale)->latest()->first(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    protected function detectTrafficSource(Request $request): string
    {
        $utm = trim((string) $request->query('utm_source', ''));
        if ($utm !== '') {
            return Str::lower(substr($utm, 0, 50));
        }

        $host = Str::lower((string) parse_url((string) $request->headers->get('referer', ''), PHP_URL_HOST));
        if ($host === '' || str_contains($host, parse_url(config('app.url'), PHP_URL_HOST) ?: 'bangladeshnewsmedia.net')) {
            return 'direct';
        }
        if (str_contains($host, 'google.')) {
            return 'google';
        }
        if (str_contains($host, 'facebook.') || str_contains($host, 'fb.com')) {
            return 'facebook';
        }
        if (str_contains($host, 'youtube.') || str_contains($host, 'youtu.be')) {
            return 'youtube';
        }
        if (str_contains($host, 't.co') || str_contains($host, 'twitter.') || str_contains($host, 'x.com')) {
            return 'x';
        }

        return substr($host, 0, 50);
    }
}
