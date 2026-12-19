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
use App\Services\Portal\PortalCacheService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalController extends Controller
{
    /** @var array<int, string> */
    private const CARD_COLUMNS = [
        'id',
        'short_code',
        'translation_group_id',
        'locale',
        'category_id',
        'author_id',
        'media_item_id',
        'kicker',
        'title',
        'subtitle',
        'excerpt',
        'featured_image',
        'featured_image_caption',
        'image_alt',
        'photo_credit_type',
        'article_type',
        'video_url',
        'dateline',
        'status',
        'is_breaking',
        'is_featured',
        'published_at',
        'views_count',
    ];

    public function home(Request $request): View
    {
        $locale = $this->resolveLocale($request);

        $data = Cache::remember("portal:home:{$locale}", 180, function () use ($locale): array {
            $slots = HomepageSlot::with(['article.category', 'article.author', 'article.mediaItem'])
                ->active()
                ->where('locale', $locale)
                ->orderBy('position')
                ->get()
                ->filter(fn (HomepageSlot $slot) => $slot->article && $slot->article->status === 'published')
                ->groupBy('slot_group');

            $latestPool = Article::with(['category', 'author', 'mediaItem'])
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

            $videoPool = Article::with(['category', 'author', 'mediaItem'])
                ->published()
                ->forLocale($locale)
                ->whereIn('article_type', ['video', 'reel'])
                ->latest('published_at')
                ->limit(6)
                ->get(self::CARD_COLUMNS);

            $videoTeasers = $this->pickArticles($slots->get('video_top'), $videoPool, collect(), 3);
            $reelsAndVideos = $videoPool;

            $breakingStories = Article::with(['category', 'mediaItem'])
                ->published()
                ->forLocale($locale)
                ->where('is_breaking', true)
                ->latest('published_at')
                ->limit(5)
                ->get(['id', 'short_code', 'locale', 'category_id', 'title', 'published_at']);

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
            $verticalCategories = Category::whereIn('slug', $verticalSlugs)
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get();

            $verticalSections = $verticalCategories
                ->map(function (Category $category) use ($locale) {
                    $category->setRelation(
                        'articles',
                        Article::with(['category', 'author', 'mediaItem'])
                            ->published()
                            ->forLocale($locale)
                            ->where('category_id', $category->id)
                            ->latest('published_at')
                            ->limit(4)
                            ->get(self::CARD_COLUMNS)
                    );

                    return $category;
                })
                ->filter(fn (Category $category) => $category->articles->isNotEmpty());

            $mostRead = Article::with(['category', 'author', 'mediaItem'])
                ->published()
                ->forLocale($locale)
                ->orderByDesc('views_count')
                ->limit(6)
                ->get(self::CARD_COLUMNS);

            $mostDiscussed = Schema::hasTable('article_comments')
                ? Article::with(['category', 'author', 'mediaItem'])
                    ->withCount(['comments as approved_comments_count' => fn ($q) => $q->where('status', 'approved')])
                    ->published()
                    ->forLocale($locale)
                    ->orderByDesc('approved_comments_count')
                    ->orderByDesc('views_count')
                    ->limit(6)
                    ->get(self::CARD_COLUMNS)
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

            return [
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
            ];
        });

        return view('portal.home', $data);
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
        $page = max(1, $request->integer('page', 1));
        $v = PortalCacheService::articleVersion();

        $articles = Cache::remember("portal:category:{$category->id}:{$locale}:v{$v}:p{$page}", 300, function () use ($category, $locale) {
            return Article::with(['category', 'author', 'mediaItem'])
                ->published()
                ->forLocale($locale)
                ->where('category_id', $category->id)
                ->latest('published_at')
                ->paginate(16, self::CARD_COLUMNS);
        });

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

        $articles = Article::with(['category', 'author', 'mediaItem'])
            ->published()
            ->forLocale($locale)
            ->when($query !== '', function ($builder) use ($query) {
                if (DB::getDriverName() === 'mysql' && mb_strlen($query) >= 3) {
                    $boolean = collect(preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY))
                        ->map(fn (string $term) => '+' . preg_replace('/[+\-><\(\)~*\"@]+/', '', $term) . '*')
                        ->filter(fn (string $term) => $term !== '+*')
                        ->implode(' ');

                    if ($boolean !== '') {
                        $builder->whereRaw('MATCH(title, subtitle, excerpt, body) AGAINST (? IN BOOLEAN MODE)', [$boolean]);

                        return;
                    }
                }

                $builder->where(function ($sub) use ($query) {
                    $sub->where('title', 'like', "%{$query}%")
                        ->orWhere('subtitle', 'like', "%{$query}%")
                        ->orWhere('excerpt', 'like', "%{$query}%")
                        ->orWhere('body', 'like', "%{$query}%");
                });
            })
            ->latest('published_at')
            ->paginate(16, self::CARD_COLUMNS)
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

        $cached = Cache::remember("portal:article:{$shortCode}", 600, function () use ($shortCode): ?array {
            $article = Article::with(['category', 'author', 'tags', 'mediaItem'])
                ->published()
                ->where('short_code', $shortCode)
                ->first();

            if (! $article) {
                return null;
            }

            $articleLocale = $article->locale;
            $translation = $article->linkedTranslation();

            $related = Article::with(['category', 'author', 'mediaItem'])
                ->published()
                ->forLocale($articleLocale)
                ->where('id', '!=', $article->id)
                ->where('category_id', $article->category_id)
                ->latest('published_at')
                ->limit(4)
                ->get(self::CARD_COLUMNS);

            $sidebarStories = Article::with(['category', 'mediaItem'])
                ->published()
                ->forLocale($articleLocale)
                ->where('id', '!=', $article->id)
                ->latest('published_at')
                ->limit(5)
                ->get(self::CARD_COLUMNS);

            return compact('article', 'translation', 'related', 'sidebarStories');
        });

        if (! $cached || ! $cached['article'] || $cached['article']->status !== 'published') {
            abort(404);
        }

        /** @var Article $article */
        $article = $cached['article'];
        if ($article->locale !== $locale) {
            $locale = $article->locale;
        }

        // Increment view counter outside cache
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

        $translation = $cached['translation'];
        $switchUrl = $translation
            ? $translation->localizedUrl()
            : ($locale === 'bn' ? route('en.home') : route('bn.home'));

        $commentsEnabled = AiNewsSetting::getValue('comments_enabled', '0') === '1';
        $approvedComments = ($commentsEnabled && Schema::hasTable('article_comments'))
            ? $article->comments()->where('status', 'approved')->limit(50)->get()
            : collect();

        return view('portal.article', [
            'locale' => $locale,
            'article' => $article,
            'translation' => $translation,
            'switchUrl' => $switchUrl,
            'related' => $cached['related'],
            'sidebarStories' => $cached['sidebarStories'],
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
        return Cache::remember('portal:nav_categories', 3600, fn () => Category::where('is_active', true)
            ->where('show_in_nav', true)
            ->orderBy('sort_order')
            ->get());
    }

    protected function allCategories(): Collection
    {
        return Cache::remember('portal:all_categories', 3600, fn () => Category::where('is_active', true)
            ->orderBy('sort_order')
            ->get());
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
        $locale = in_array($request->input('locale'), ['bn', 'en'], true) ? $request->input('locale') : 'bn';
        $message = $locale === 'en'
            ? 'Please check your email to confirm your subscription.'
            : 'সাবস্ক্রিপশন নিশ্চিত করতে অনুগ্রহ করে আপনার ইমেইল চেক করুন।';

        if (filled($request->input('website_hp'))) {
            return back()->with('newsletter_success', $message);
        }

        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:180'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        $email = mb_strtolower(trim($data['email']));
        $locale = $data['locale'] ?? 'bn';

        if (Schema::hasTable('newsletter_subscribers')) {
            app(\App\Services\Portal\NewsletterSubscriptionService::class)
                ->subscribe($email, $locale, $request->ip());
        }

        $existing = json_decode((string) AiNewsSetting::getValue('newsletter_subscribers', '[]'), true);
        if (! is_array($existing)) {
            $existing = [];
        }

        if (! in_array($email, $existing, true)) {
            $existing[] = $email;
            AiNewsSetting::setValue('newsletter_subscribers', json_encode($existing));
        }

        return back()->with('newsletter_success', $message);
    }

    public function storeComment(Request $request): RedirectResponse
    {
        if (AiNewsSetting::getValue('comments_enabled', '0') !== '1') {
            abort(403, 'Comments are currently disabled.');
        }

        $locale = in_array($request->input('locale'), ['bn', 'en'], true) ? $request->input('locale') : 'bn';
        $msg = $locale === 'en'
            ? 'Thank you! Your comment is awaiting moderation.'
            : 'ধন্যবাদ! আপনার মন্তব্যটি অনুমোদনের জন্য অপেক্ষমাণ রয়েছে।';

        if (filled($request->input('website_hp'))) {
            return back()->with('comment_success', $msg);
        }

        $data = $request->validate([
            'article_id' => ['required', 'integer', 'exists:articles,id'],
            'author_name' => ['required', 'string', 'min:2', 'max:100'],
            'author_email' => ['nullable', 'email:rfc', 'max:150'],
            'body' => ['required', 'string', 'min:3', 'max:1000'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        $articleExists = Article::published()->whereKey($data['article_id'])->exists();
        if (! $articleExists) {
            return back()->withErrors(['article_id' => 'Comments are only allowed on published articles.'])->withInput();
        }

        $cleanAuthor = trim(strip_tags($data['author_name']));
        $cleanBody = trim(strip_tags($data['body']));

        if (mb_strlen($cleanAuthor) < 2) {
            return back()->withErrors(['author_name' => 'Please enter a valid name.'])->withInput();
        }

        if (mb_strlen($cleanBody) < 3) {
            return back()->withErrors(['body' => 'Please enter a valid comment.'])->withInput();
        }

        $isDuplicateRecent = ArticleComment::where('article_id', $data['article_id'])
            ->where('body', $cleanBody)
            ->where('ip_address', $request->ip())
            ->where('created_at', '>=', now()->subMinutes(5))
            ->exists();

        if (! $isDuplicateRecent) {
            ArticleComment::create([
                'article_id' => $data['article_id'],
                'author_name' => $cleanAuthor,
                'author_email' => isset($data['author_email']) ? mb_strtolower(trim($data['author_email'])) : null,
                'body' => $cleanBody,
                'status' => 'pending',
                'ip_address' => $request->ip(),
            ]);
        }

        return back()->with('comment_success', $msg);
    }

    public function votePoll(Request $request, Poll $poll): RedirectResponse
    {
        if (! $poll->is_active || ($poll->ends_at !== null && $poll->ends_at->isPast())) {
            abort(403, 'This poll is no longer active.');
        }

        $locale = in_array($request->input('locale'), ['bn', 'en'], true) ? $request->input('locale') : $poll->locale;

        if (filled($request->input('website_hp'))) {
            $msg = $locale === 'en' ? 'Your vote has been recorded!' : 'আপনার ভোট গৃহীত হয়েছে!';

            return back()->with('poll_success', $msg);
        }

        $data = $request->validate([
            'poll_option_id' => ['required', 'integer'],
            'locale' => ['nullable', 'in:bn,en'],
        ]);

        $option = PollOption::where('id', $data['poll_option_id'])
            ->where('poll_id', $poll->id)
            ->first();

        if (! $option) {
            return back()->withErrors([
                'poll_option_id' => $locale === 'en' ? 'Invalid poll option selected.' : 'অবৈধ জরিপ বিকল্প নির্বাচন করা হয়েছে।',
            ]);
        }

        $ipHash = hash('sha256', ($request->ip() ?? '127.0.0.1') . '|' . $poll->id);

        if (PollVote::where('poll_id', $poll->id)->where('ip_hash', $ipHash)->exists()) {
            return back()->withErrors([
                'poll_option_id' => $locale === 'en' ? 'You have already voted in this poll.' : 'আপনি ইতিমধ্যেই এই জরিপে ভোট দিয়েছেন।',
            ]);
        }

        try {
            DB::transaction(function () use ($poll, $option, $ipHash) {
                PollVote::create([
                    'poll_id' => $poll->id,
                    'poll_option_id' => $option->id,
                    'ip_hash' => $ipHash,
                ]);
                $option->increment('votes_count');
            });
        } catch (\Illuminate\Database\QueryException) {
            return back()->withErrors([
                'poll_option_id' => $locale === 'en' ? 'You have already voted in this poll.' : 'আপনি ইতিমধ্যেই এই জরিপে ভোট দিয়েছেন।',
            ]);
        }

        $msg = $locale === 'en' ? 'Your vote has been recorded!' : 'আপনার ভোট গৃহীত হয়েছে!';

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
