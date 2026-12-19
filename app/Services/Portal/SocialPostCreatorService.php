<?php

namespace App\Services\Portal;

use App\Models\Article;
use App\Models\SocialPost;

class SocialPostCreatorService
{
    public function __construct(
        private readonly SocialCaptionGeneratorService $captionGenerator,
    ) {}

    public function createForArticle(Article $article, string $platform = 'facebook', bool $useAiCaption = true): ?SocialPost
    {
        if ($article->status !== 'published') {
            return null;
        }

        $idempotencyKey = hash('sha256', "article:{$article->id}:{$platform}");

        $existing = SocialPost::where('idempotency_key', $idempotencyKey)
            ->orWhere(function ($q) use ($article, $platform) {
                $q->where('article_id', $article->id)->where('platform', $platform);
            })
            ->first();

        if ($existing) {
            return $existing;
        }

        $generated = $useAiCaption
            ? $this->captionGenerator->generate($article)
            : ['caption' => $this->captionGenerator->fallbackCaption($article), 'is_ai_generated' => false];

        return SocialPost::create([
            'article_id' => $article->id,
            'platform' => $platform,
            'locale' => $article->locale,
            'message' => $generated['caption'],
            'target_url' => $article->localizedUrl(),
            'image_url' => $article->imageUrl(),
            'caption_source' => $generated['is_ai_generated'] ? 'ai' : 'template',
            'is_ai_generated' => $generated['is_ai_generated'],
            // Never auto-publish unapproved captions; require editorial approval
            'status' => 'pending_approval',
            'idempotency_key' => $idempotencyKey,
            'attempts' => 0,
            'max_attempts' => 3,
        ]);
    }
}
