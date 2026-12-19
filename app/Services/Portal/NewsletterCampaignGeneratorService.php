<?php

namespace App\Services\Portal;

use App\Models\Article;
use App\Models\NewsletterCampaign;
use App\Services\AiNewsroom\Providers\AiProviderFactory;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class NewsletterCampaignGeneratorService
{
    public function __construct(
        private readonly AiProviderFactory $providerFactory,
    ) {}

    /**
     * Select eligible published articles for a campaign type and locale.
     *
     * @return Collection<int, Article>
     */
    public function selectArticles(string $locale = 'bn', string $type = 'daily_digest', int $limit = 5): Collection
    {
        $query = Article::with('category')
            ->published()
            ->forLocale($locale === 'en' ? 'en' : 'bn');

        if ($type === 'breaking_alert') {
            $query->where('is_breaking', true)->latest('published_at');
        } elseif ($type === 'weekly_digest') {
            $query->where('published_at', '>=', now()->subDays(7))
                ->orderByDesc('views_count')
                ->latest('published_at');
        } else {
            $query->orderByDesc('views_count')->latest('published_at');
        }

        return $query->limit($limit)->get();
    }

    /**
     * Build a draft/pending_approval campaign with AI-assisted subject, intro, and closing.
     */
    public function generateDraftCampaign(string $locale = 'bn', string $type = 'daily_digest', ?int $createdBy = null): NewsletterCampaign
    {
        $locale = $locale === 'en' ? 'en' : 'bn';
        $articles = $this->selectArticles($locale, $type, 5);

        $defaultSubject = $locale === 'en'
            ? 'BNM ' . ($type === 'weekly_digest' ? 'Weekly' : 'Daily') . ' Top Stories — ' . now()->format('d M Y')
            : 'বিএনএম ' . ($type === 'weekly_digest' ? 'সাপ্তাহিক' : 'দৈনিক') . ' শীর্ষ সংবাদ — ' . now()->format('d M Y');

        $defaultIntro = $locale === 'en'
            ? 'Here are the most important verified stories from Bangladesh News Media.'
            : 'বাংলাদেশ নিউজ মিডিয়ার আজকের বাছাইকৃত ও যাচাইকৃত গুরুত্বপূর্ণ সংবাদসমূহ।';

        $defaultClosing = $locale === 'en'
            ? 'Thank you for reading Bangladesh News Media. Stay informed.'
            : 'বাংলাদেশ নিউজ মিডিয়ার সাথে থাকার জন্য ধন্যবাদ।';

        $subject = $defaultSubject;
        $intro = $defaultIntro;
        $closing = $defaultClosing;
        $isAi = false;

        if ($articles->isNotEmpty()) {
            try {
                $config = $this->providerFactory->activeTextConfig();
                if ($config->hasRemainingBudget()) {
                    $provider = $this->providerFactory->makeTextProvider($config);
                    $headlines = $articles->pluck('title')->map(fn ($t, $i) => ($i + 1) . '. ' . $t)->implode("\n");
                    $systemPrompt = $locale === 'en'
                        ? 'You are a senior news editor. Write a factual newsletter subject, short intro, and short closing based ONLY on these headlines. Return JSON {"subject": "...", "intro": "...", "closing": "..."}.'
                        : 'You are a senior Bangladeshi news editor. Write a factual Bangla newsletter subject, short intro, and short closing based ONLY on these headlines. Return JSON {"subject": "...", "intro": "...", "closing": "..."}.';

                    $res = $provider->generateJson($systemPrompt, "Type: {$type}\nHeadlines:\n{$headlines}", $config);
                    $decoded = $res['decoded'] ?? [];
                    if (filled($decoded['subject'] ?? null) && mb_strlen((string) $decoded['subject']) >= 8) {
                        $subject = Str::limit(trim((string) $decoded['subject']), 180, '');
                        $intro = filled($decoded['intro'] ?? null) ? Str::limit(trim((string) $decoded['intro']), 400, '') : $defaultIntro;
                        $closing = filled($decoded['closing'] ?? null) ? Str::limit(trim((string) $decoded['closing']), 250, '') : $defaultClosing;
                        $isAi = true;
                    }
                }
            } catch (\Throwable) {
                // Fall back to safe template copy
            }
        }

        return NewsletterCampaign::create([
            'title' => $defaultSubject,
            'subject' => $subject,
            'locale' => $locale,
            'type' => $type,
            'status' => 'pending_approval',
            'intro_text' => $intro,
            'closing_text' => $closing,
            'article_ids' => $articles->pluck('id')->values()->all(),
            'is_ai_generated' => $isAi,
            'created_by' => $createdBy,
        ]);
    }
}
