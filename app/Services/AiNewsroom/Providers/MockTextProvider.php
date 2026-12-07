<?php

namespace App\Services\AiNewsroom\Providers;

use App\Models\AiNewsProviderConfig;
use App\Services\AiNewsroom\Contracts\AiTextProviderInterface;

class MockTextProvider implements AiTextProviderInterface
{
    public function generateJson(string $systemPrompt, string $userPrompt, AiNewsProviderConfig $config): array
    {
        $isFactCheck = str_contains($systemPrompt, 'FACT_EXTRACTION');
        $isBangla = str_contains($userPrompt, 'TARGET_LANGUAGE: bn');

        if ($isFactCheck) {
            $payload = [
                'main_event' => 'Verified news event extracted from authorized source.',
                'people_involved' => [],
                'organizations' => ['Bangladesh News Media'],
                'locations' => ['Bangladesh'],
                'dates_and_times' => [now()->toDateString()],
                'important_figures' => [],
                'quotations' => [],
                'background_information' => 'Contextual summary based strictly on permitted source metadata.',
                'confirmed_facts' => ['Source published an authorized update on this topic.'],
                'unverified_claims' => [],
                'contradictions' => [],
                'is_high_impact' => false,
                'verification_status' => 'verified',
                'verification_notes' => 'All facts consistent with authorized source.',
            ];
        } elseif ($isBangla) {
            $payload = [
                'kicker' => 'বিশেষ সংবাদ',
                'headline' => 'স্বয়ংক্রিয়ভাবে যাচাইকৃত মূল সংবাদ শিরোনাম',
                'alternative_headline' => 'অনুমোদিত সূত্র থেকে প্রাপ্ত তথ্যের ভিত্তিতে প্রস্তুতকৃত প্রতিবেদন',
                'summary' => 'অনুমোদিত সংবাদ সূত্র থেকে প্রাপ্ত যাচাইকৃত তথ্যের ভিত্তিতে তৈরি একটি মৌলিক বাংলা প্রতিবেদন।',
                'introduction' => 'অনুমোদিত ও যাচাইকৃত তথ্যের ভিত্তিতে এই প্রতিবেদনটি তৈরি করা হয়েছে।',
                'body_sections' => [
                    ['subheading' => 'ঘটনার মূল বিবরণ', 'paragraph' => 'সংশ্লিষ্ট অনুমোদিত সূত্র থেকে প্রাপ্ত তথ্য অনুযায়ী ঘটনাটি গুরুত্বের সঙ্গে পর্যবেক্ষণ করা হচ্ছে।'],
                    ['subheading' => 'প্রেক্ষাপট ও বিশ্লেষণ', 'paragraph' => 'বিশেষজ্ঞ ও সংশ্লিষ্ট মহলের মতে, নির্ভরযোগ্য তথ্য যাচাইয়ের মাধ্যমে সঠিক সংবাদ পরিবেশন জরুরি।'],
                ],
                'important_facts' => ['অনুমোদিত সূত্র থেকে যাচাইকৃত', 'মৌলিক সম্পাদনা কাঠামোয় লিখিত'],
                'conclusion' => 'পরবর্তী হালনাগাদ তথ্য পাওয়া গেলে তা দ্রুত পাঠকদের জন্য প্রকাশ করা হবে।',
                'suggested_category_slug' => 'bangladesh',
                'focus_keywords' => 'বাংলাদেশ, সংবাদ, প্রতিবেদন',
                'tags' => ['বাংলাদেশ', 'সংবাদ'],
                'seo_title' => 'স্বয়ংক্রিয়ভাবে যাচাইকৃত মূল সংবাদ শিরোনাম',
                'meta_description' => 'অনুমোদিত সংবাদ সূত্র থেকে প্রাপ্ত যাচাইকৃত তথ্যের ভিত্তিতে তৈরি মৌলিক প্রতিবেদন।',
                'image_prompt' => 'Clean editorial newsroom illustration representing civic development in Bangladesh, flat vector style, green and red accents',
                'image_alt' => 'বাংলাদেশ সংবাদ বিষয়ক সম্পাদনা চিত্র',
            ];
        } else {
            $payload = [
                'kicker' => 'News Report',
                'headline' => 'Verified Original Report Based on Authorized Source',
                'alternative_headline' => 'Independent editorial summary prepared from verified facts',
                'summary' => 'An original news report written from verified, permitted factual data.',
                'introduction' => 'Based on verified information from an authorized news feed, key developments have been confirmed.',
                'body_sections' => [
                    ['subheading' => 'Key Developments', 'paragraph' => 'Authorized reporting confirms the primary details of the event without unverified speculation.'],
                    ['subheading' => 'Context and Outlook', 'paragraph' => 'Observers note that transparent, fact-checked updates help readers follow complex developments clearly.'],
                ],
                'important_facts' => ['Verified via authorized feed', 'Independently structured and written'],
                'conclusion' => 'Further verified updates will follow as official details emerge.',
                'suggested_category_slug' => 'bangladesh',
                'focus_keywords' => 'Bangladesh, News, Verified Report',
                'tags' => ['Bangladesh', 'News'],
                'seo_title' => 'Verified Original Report Based on Authorized Source',
                'meta_description' => 'An original news report written from verified, permitted factual data.',
                'image_prompt' => 'Clean editorial illustration of a modern newsroom and civic progress, minimalist flat editorial style',
                'image_alt' => 'Editorial illustration accompanying verified news report',
            ];
        }

        return [
            'content' => (string) json_encode($payload, JSON_UNESCAPED_UNICODE),
            'input_tokens' => 350,
            'output_tokens' => 420,
            'cost_usd' => 0.00050,
            'model' => $config->model ?: 'mock-news-v1',
        ];
    }
}
