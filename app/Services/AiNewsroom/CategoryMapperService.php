<?php

namespace App\Services\AiNewsroom;

use App\Models\AiNewsAutomationRule;
use App\Models\AiNewsSource;
use App\Models\Category;

class CategoryMapperService
{
    public function resolveCategory(
        AiNewsSource $source,
        string $headline,
        string $summary,
        ?string $aiSuggestedSlug = null
    ): array {
        $locale = $source->target_language ?: 'bn';
        $haystack = mb_strtolower($headline . ' ' . $summary);

        // 1. Keyword-based automation rules (sorted by priority)
        $rules = AiNewsAutomationRule::with('category')
            ->where('is_active', true)
            ->where('locale', $locale)
            ->orderBy('priority')
            ->get();

        foreach ($rules as $rule) {
            if (! $rule->category || ! $rule->category->is_active) {
                continue;
            }

            foreach ($rule->keywords ?? [] as $keyword) {
                $kw = mb_strtolower(trim((string) $keyword));
                if ($kw !== '' && str_contains($haystack, $kw)) {
                    return [
                        'category_id' => $rule->category->id,
                        'writing_instructions' => $rule->writing_instructions,
                    ];
                }
            }
        }

        // 2. AI-suggested category slug (never overrides disabled/inactive categories)
        if (filled($aiSuggestedSlug)) {
            $aiCat = Category::where('slug', trim($aiSuggestedSlug))
                ->where('is_active', true)
                ->first();

            if ($aiCat) {
                return [
                    'category_id' => $aiCat->id,
                    'writing_instructions' => null,
                ];
            }
        }

        // 3. Source default subcategory or category
        $defaultId = $source->default_subcategory_id ?: $source->default_category_id;
        if ($defaultId) {
            $defaultCat = Category::where('id', $defaultId)->where('is_active', true)->first();
            if ($defaultCat) {
                return [
                    'category_id' => $defaultCat->id,
                    'writing_instructions' => null,
                ];
            }
        }

        // 4. Fallback to first active category
        $fallback = Category::where('is_active', true)->orderBy('sort_order')->firstOrFail();

        return [
            'category_id' => $fallback->id,
            'writing_instructions' => null,
        ];
    }
}
