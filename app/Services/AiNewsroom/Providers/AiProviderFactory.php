<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiImageProviderInterface;
use App\Services\AiNewsroom\Contracts\AiTextProviderInterface;

class AiProviderFactory
{
    public function activeTextConfig(): AiNewsProviderConfig
    {
        return AiNewsProviderConfig::where('capability', 'text')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first()
            ?? new AiNewsProviderConfig([
                'name' => 'Default Mock Text',
                'capability' => 'text',
                'provider' => 'mock',
                'model' => 'mock-news-v1',
                'temperature' => 0.3,
                'max_tokens' => 2000,
                'timeout_seconds' => 30,
                'retry_limit' => 2,
                'monthly_budget_usd' => 50,
            ]);
    }

    public function activeImageConfig(): AiNewsProviderConfig
    {
        return AiNewsProviderConfig::where('capability', 'image')
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->first()
            ?? new AiNewsProviderConfig([
                'name' => 'Default Mock Image',
                'capability' => 'image',
                'provider' => 'mock',
                'model' => 'mock-editorial-svg',
                'timeout_seconds' => 30,
                'retry_limit' => 2,
                'image_quality' => 'standard',
                'image_size' => '1792x1024',
                'image_style' => 'editorial illustration',
                'monthly_budget_usd' => 50,
            ]);
    }

    public function makeTextProvider(AiNewsProviderConfig $config): AiTextProviderInterface
    {
        return match ($config->provider) {
            'openai' => app(OpenAiTextProvider::class),
            'gemini' => app(GeminiTextProvider::class),
            default => app(MockTextProvider::class),
        };
    }

    public function makeImageProvider(AiNewsProviderConfig $config): AiImageProviderInterface
    {
        return match ($config->provider) {
            'openai' => app(OpenAiImageProvider::class),
            default => app(MockImageProvider::class),
        };
    }
}
