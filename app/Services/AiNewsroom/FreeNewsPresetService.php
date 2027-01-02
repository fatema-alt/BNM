<?php

namespace App\Services\AiNewsroom;

use App\Models\AiNewsSource;
use App\Models\Category;

class FreeNewsPresetService
{
    /**
     * Install or update free Bangla and English news API/RSS presets.
     *
     * @return array{created: int, existing: int}
     */
    public function installPresets(): array
    {
        $defaultCategoryId = Category::where('slug', 'bangladesh')->value('id')
            ?? Category::where('is_active', true)->orderBy('sort_order')->value('id');
        $worldCategoryId = Category::where('slug', 'world')->value('id') ?? $defaultCategoryId;

        $presets = [
            [
                'name' => 'Google News Bangladesh (বাংলা)',
                'source_type' => 'rss',
                'website_url' => 'https://news.google.com/?hl=bn&gl=BD&ceid=BD:bn',
                'feed_url' => 'https://news.google.com/rss?hl=bn&gl=BD&ceid=BD:bn',
                'api_endpoint' => null,
                'language' => 'bn',
                'target_language' => 'bn',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 15,
                'is_enabled' => true,
                'permission_status' => 'authorized',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 15,
            ],
            [
                'name' => 'BBC News বাংলা',
                'source_type' => 'rss',
                'website_url' => 'https://www.bbc.com/bengali',
                'feed_url' => 'https://feeds.bbci.co.uk/bengali/rss.xml',
                'api_endpoint' => null,
                'language' => 'bn',
                'target_language' => 'bn',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 15,
                'is_enabled' => true,
                'permission_status' => 'authorized',
                'reliability_rating' => 9,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 15,
            ],
            [
                'name' => 'Google News Bangladesh (English)',
                'source_type' => 'rss',
                'website_url' => 'https://news.google.com/?hl=en-BD&gl=BD&ceid=BD:en',
                'feed_url' => 'https://news.google.com/rss?hl=en-BD&gl=BD&ceid=BD:en',
                'api_endpoint' => null,
                'language' => 'en',
                'target_language' => 'en',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 15,
                'is_enabled' => true,
                'permission_status' => 'authorized',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 15,
            ],
            [
                'name' => 'BBC World News (English)',
                'source_type' => 'rss',
                'website_url' => 'https://www.bbc.com/news/world',
                'feed_url' => 'https://feeds.bbci.co.uk/news/world/rss.xml',
                'api_endpoint' => null,
                'language' => 'en',
                'target_language' => 'en',
                'country' => 'INTL',
                'default_category_id' => $worldCategoryId,
                'scan_interval_minutes' => 15,
                'is_enabled' => true,
                'permission_status' => 'authorized',
                'reliability_rating' => 9,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 15,
            ],
            [
                'name' => 'NewsData.io Free API (বাংলা)',
                'source_type' => 'news_api',
                'website_url' => 'https://newsdata.io',
                'feed_url' => null,
                'api_endpoint' => 'https://newsdata.io/api/1/latest?country=bd&language=bn',
                'language' => 'bn',
                'target_language' => 'bn',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 30,
                'is_enabled' => false,
                'permission_status' => 'licensed',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 10,
            ],
            [
                'name' => 'NewsData.io Free API (English)',
                'source_type' => 'news_api',
                'website_url' => 'https://newsdata.io',
                'feed_url' => null,
                'api_endpoint' => 'https://newsdata.io/api/1/latest?country=bd&language=en',
                'language' => 'en',
                'target_language' => 'en',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 30,
                'is_enabled' => false,
                'permission_status' => 'licensed',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 10,
            ],
            [
                'name' => 'GNews.io Free API (বাংলা)',
                'source_type' => 'news_api',
                'website_url' => 'https://gnews.io',
                'feed_url' => null,
                'api_endpoint' => 'https://gnews.io/api/v4/top-headlines?lang=bn&country=bd',
                'language' => 'bn',
                'target_language' => 'bn',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 30,
                'is_enabled' => false,
                'permission_status' => 'licensed',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 10,
            ],
            [
                'name' => 'GNews.io Free API (English)',
                'source_type' => 'news_api',
                'website_url' => 'https://gnews.io',
                'feed_url' => null,
                'api_endpoint' => 'https://gnews.io/api/v4/top-headlines?lang=en&country=bd',
                'language' => 'en',
                'target_language' => 'en',
                'country' => 'BD',
                'default_category_id' => $defaultCategoryId,
                'scan_interval_minutes' => 30,
                'is_enabled' => false,
                'permission_status' => 'licensed',
                'reliability_rating' => 8,
                'publishing_mode' => 'full_auto',
                'writing_style' => 'direct_feed',
                'generate_images' => true,
                'rate_limit_per_hour' => 10,
            ],
        ];

        $created = 0;
        $existing = 0;

        foreach ($presets as $preset) {
            $exists = AiNewsSource::where('name', $preset['name'])->exists();
            if ($exists) {
                $existing++;

                continue;
            }

            AiNewsSource::create($preset);
            $created++;
        }

        return ['created' => $created, 'existing' => $existing];
    }

    /**
     * Switch existing news sources and AI Newsroom settings to Sports-Only mode.
     *
     * @return array{updated: int}
     */
    public function configureSportsOnly(): array
    {
        \App\Models\AiNewsSetting::setSportsOnly(true);

        $sportsCategoryId = Category::where('slug', 'sports')->value('id');
        $updated = 0;

        $sources = AiNewsSource::all();
        foreach ($sources as $source) {
            $changes = [];
            if ($sportsCategoryId) {
                $changes['default_category_id'] = $sportsCategoryId;
            }

            if ($source->name === 'BBC World News (English)' || str_contains((string) $source->feed_url, 'feeds.bbci.co.uk/news/world/rss.xml')) {
                $changes['name'] = 'BBC Sport (English)';
                $changes['website_url'] = 'https://www.bbc.com/sport';
                $changes['feed_url'] = 'https://feeds.bbci.co.uk/sport/rss.xml';
            }

            if ($source->source_type === 'news_api' && filled($source->api_endpoint)) {
                $endpoint = (string) $source->api_endpoint;
                if ((str_contains($endpoint, 'newsdata.io') || str_contains($endpoint, 'gnews.io')) && ! str_contains($endpoint, 'category=')) {
                    $changes['api_endpoint'] = $endpoint . (str_contains($endpoint, '?') ? '&' : '?') . 'category=sports';
                }
            }

            if ($changes !== []) {
                $source->update($changes);
                $updated++;
            }
        }

        return ['updated' => $updated];
    }
}
