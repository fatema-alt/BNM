<?php

namespace App\Services\Portal;

use App\Models\Article;
use App\Services\AiNewsroom\Providers\AiProviderFactory;
use Illuminate\Support\Str;

class SocialCaptionGeneratorService
{
    public function __construct(
        private readonly AiProviderFactory $providerFactory,
    ) {}

    /**
     * Generate a factual, non-clickbait social caption for an article.
     *
     * @return array{caption: string, is_ai_generated: bool}
     */
    public function generate(Article $article): array
    {
        $locale = $article->locale === 'en' ? 'en' : 'bn';
        $url = $article->localizedUrl();

        try {
            $config = $this->providerFactory->activeTextConfig();
            if ($config->hasRemainingBudget()) {
                $provider = $this->providerFactory->makeTextProvider($config);
                $prefix = $article->is_breaking
                    ? ($locale === 'bn' ? 'ব্রেকিং নিউজ: ' : 'BREAKING: ')
                    : '';

                $systemPrompt = $locale === 'bn'
                    ? 'You are a senior Bangladeshi news editor writing a concise, factual Bangla social media caption. Never invent facts, avoid clickbait, and return JSON {"caption": "..."}.'
                    : 'You are a senior news editor writing a concise, factual English social media caption. Never invent facts, avoid clickbait, and return JSON {"caption": "..."}.';

                $excerpt = Str::limit(strip_tags((string) ($article->excerpt ?: $article->body)), 350);
                $userPrompt = "Headline: {$article->title}\nCategory: " . ($article->category?->label($locale) ?? '') . "\nSummary: {$excerpt}\nBreaking: " . ($article->is_breaking ? 'Yes' : 'No');

                $result = $provider->generateJson($systemPrompt, $userPrompt, $config);
                $rawCaption = trim((string) ($result['decoded']['caption'] ?? $result['decoded']['summary'] ?? ''));

                if ($rawCaption !== '' && mb_strlen($rawCaption) >= 15) {
                    $finalCaption = Str::limit($prefix . $rawCaption, 320) . "\n\n{$url}";

                    return [
                        'caption' => $finalCaption,
                        'is_ai_generated' => true,
                    ];
                }
            }
        } catch (\Throwable) {
            // Fall back safely to factual template
        }

        return [
            'caption' => $this->fallbackCaption($article),
            'is_ai_generated' => false,
        ];
    }

    public function fallbackCaption(Article $article): string
    {
        $prefix = $article->is_breaking
            ? ($article->locale === 'en' ? 'BREAKING: ' : 'ব্রেকিং: ')
            : '';

        $lines = [$prefix . $article->title];
        if (filled($article->excerpt)) {
            $lines[] = Str::limit(strip_tags((string) $article->excerpt), 180);
        }
        $lines[] = $article->localizedUrl();

        return implode("\n\n", $lines);
    }
}
