<?php

namespace App\Services\AiNewsroom;

use App\Models\Article;
use App\Models\Tag;
use Illuminate\Support\Str;

class SeoGeneratorService
{
    /**
     * @param  array<string, mixed>  $generated
     * @return array<string, mixed>
     */
    public function buildSeoFields(array $generated, Article $article): array
    {
        $seoTitle = Str::limit($this->toText($generated['seo_title'] ?? $article->title), 70, '');
        $metaDescription = Str::limit(
            $this->toText($generated['meta_description'] ?? $article->excerpt ?? strip_tags($article->body)),
            158,
            '...'
        );
        $focusKeywords = Str::limit($this->toText($generated['focus_keywords'] ?? ''), 180, '');
        $imageAlt = Str::limit($this->toText($generated['image_alt'] ?? $article->title), 140, '');

        return [
            'seo_title' => $seoTitle,
            'meta_description' => $metaDescription,
            'focus_keywords' => $focusKeywords,
            'image_alt' => $imageAlt,
            'canonical_url' => $article->localizedUrl(),
        ];
    }

    private function toText(mixed $value): string
    {
        if (is_array($value)) {
            $flat = [];
            array_walk_recursive($value, function ($item) use (&$flat) {
                if (is_scalar($item) && (string) $item !== '') {
                    $flat[] = (string) $item;
                }
            });

            return implode(', ', $flat);
        }

        return (string) ($value ?? '');
    }

    /**
     * @param  array<int, string>  $tagNames
     */
    public function syncTags(Article $article, array $tagNames, string $locale): void
    {
        $tagIds = [];
        foreach (array_slice($tagNames, 0, 6) as $rawName) {
            $name = trim((string) $rawName);
            if ($name === '') {
                continue;
            }

            $slug = Str::slug($name);
            if ($slug === '') {
                $slug = 'topic-' . substr(md5($name), 0, 8);
            }

            $tag = Tag::firstOrCreate(
                ['slug' => $slug],
                [
                    'name_bn' => $locale === 'bn' ? $name : $name,
                    'name_en' => $locale === 'en' ? $name : $name,
                    'is_trending' => false,
                ]
            );

            $tagIds[] = $tag->id;
        }

        if (! empty($tagIds)) {
            $article->tags()->syncWithoutDetaching($tagIds);
        }
    }
}
