<?php

namespace App\Services\AiNewsroom;

use App\Models\AiNewsEvent;
use App\Models\AiNewsSourceArticle;
use App\Models\Article;

class DuplicateDetectionService
{
    /**
     * Returns ['is_duplicate' => bool, 'reason' => ?string, 'event' => ?AiNewsEvent, 'existing_source_article' => ?AiNewsSourceArticle]
     */
    public function evaluate(int $sourceId, array $item): array
    {
        // 1. Exact canonical URL hash match
        $existingByUrl = AiNewsSourceArticle::where('canonical_url_hash', $item['canonical_url_hash'])->first();
        if ($existingByUrl) {
            return [
                'is_duplicate' => true,
                'reason' => 'canonical_url',
                'event' => $existingByUrl->event,
                'existing_source_article' => $existingByUrl,
            ];
        }

        // 2. External ID match within same source
        if (! empty($item['external_id'])) {
            $existingByExternal = AiNewsSourceArticle::where('source_id', $sourceId)
                ->where('external_id', $item['external_id'])
                ->first();
            if ($existingByExternal) {
                return [
                    'is_duplicate' => true,
                    'reason' => 'external_id',
                    'event' => $existingByExternal->event,
                    'existing_source_article' => $existingByExternal,
                ];
            }
        }

        // 3. Exact content fingerprint or headline hash
        $existingByFingerprint = AiNewsSourceArticle::where('content_fingerprint', $item['content_fingerprint'])
            ->orWhere('headline_hash', $item['headline_hash'])
            ->first();
        if ($existingByFingerprint) {
            return [
                'is_duplicate' => true,
                'reason' => 'fingerprint_or_headline',
                'event' => $existingByFingerprint->event,
                'existing_source_article' => $existingByFingerprint,
            ];
        }

        // 4. Cross-source event grouping via headline similarity within 72h
        $recentSourceArticles = AiNewsSourceArticle::with('event')
            ->where('created_at', '>=', now()->subHours(72))
            ->limit(150)
            ->get();

        foreach ($recentSourceArticles as $candidate) {
            if ($this->similarityScore($item['original_headline'], $candidate->original_headline) >= 0.72) {
                $event = $candidate->event;
                if ($event) {
                    $event->increment('source_count');
                    $event->update(['last_seen_at' => now()]);
                }

                return [
                    'is_duplicate' => true,
                    'reason' => 'headline_similarity_event_match',
                    'event' => $event,
                    'existing_source_article' => $candidate,
                ];
            }
        }

        // 5. Check against recently published portal articles
        $recentPublished = Article::published()
            ->where('published_at', '>=', now()->subHours(72))
            ->limit(100)
            ->get(['id', 'title']);

        foreach ($recentPublished as $published) {
            if ($this->similarityScore($item['original_headline'], $published->title) >= 0.75) {
                return [
                    'is_duplicate' => true,
                    'reason' => 'existing_published_article',
                    'event' => null,
                    'existing_source_article' => null,
                ];
            }
        }

        // Not a duplicate — create or attach an AiNewsEvent
        $eventFingerprint = hash('sha256', mb_strtolower($item['original_headline']));
        $event = AiNewsEvent::firstOrCreate(
            ['event_fingerprint' => $eventFingerprint],
            [
                'title' => $item['original_headline'],
                'source_count' => 1,
                'first_seen_at' => now(),
                'last_seen_at' => now(),
            ]
        );

        return [
            'is_duplicate' => false,
            'reason' => null,
            'event' => $event,
            'existing_source_article' => null,
        ];
    }

    public function similarityScore(string $a, string $b): float
    {
        $tokensA = $this->tokenize($a);
        $tokensB = $this->tokenize($b);

        if (empty($tokensA) || empty($tokensB)) {
            return 0.0;
        }

        $intersection = count(array_intersect($tokensA, $tokensB));
        $union = count(array_unique(array_merge($tokensA, $tokensB)));

        return $union > 0 ? $intersection / $union : 0.0;
    }

    /**
     * @return array<int, string>
     */
    private function tokenize(string $text): array
    {
        $clean = mb_strtolower((string) preg_replace('/[^\p{L}\p{N}\s]/u', ' ', $text));
        $parts = preg_split('/\s+/u', trim($clean)) ?: [];

        return array_values(array_unique(array_filter($parts, fn (string $w) => mb_strlen($w) > 2)));
    }
}
