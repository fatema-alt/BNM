<?php

namespace App\Support;

use App\Models\AiNewsSetting;
use Illuminate\Support\Str;

class SiteConfig
{
    public static function get(string $key, ?string $default = null): ?string
    {
        $val = AiNewsSetting::getValue("site:{$key}");

        return filled($val) ? $val : $default;
    }

    public static function set(string $key, ?string $value): void
    {
        AiNewsSetting::setValue("site:{$key}", filled($value) ? trim($value) : null);
    }

    public static function mediaUrl(?string $path, string $fallbackAsset): string
    {
        if (blank($path)) {
            return asset($fallbackAsset);
        }

        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        return url('/media/' . ltrim($path, '/'));
    }

    public static function name(string $locale = 'bn'): string
    {
        return $locale === 'en'
            ? (self::get('name_en', 'Bangladesh News Media') ?? 'Bangladesh News Media')
            : (self::get('name_bn', 'বাংলাদেশ নিউজ মিডিয়া') ?? 'বাংলাদেশ নিউজ মিডিয়া');
    }

    public static function tagline(string $locale = 'bn'): string
    {
        return $locale === 'en'
            ? (self::get('tagline_en', 'Information, Knowledge & Entertainment — On One Platform') ?? '')
            : (self::get('tagline_bn', 'তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!') ?? '');
    }

    public static function logoLight(): string
    {
        return self::mediaUrl(self::get('logo_light'), 'images/bnm-logo.jpg');
    }

    public static function logoDark(): string
    {
        $dark = self::get('logo_dark') ?: self::get('logo_light');

        return self::mediaUrl($dark, 'images/bnm-logo.jpg');
    }

    public static function favicon(): string
    {
        return self::mediaUrl(self::get('favicon_path'), 'images/bnm-logo.jpg');
    }

    public static function defaultOgImage(): string
    {
        return self::mediaUrl(self::get('default_og_image'), 'images/bnm-placeholder.svg');
    }

    public static function contactEmail(): string
    {
        return self::get('contact_email', 'bangladeshnewsmedia365@gmail.com') ?? 'bangladeshnewsmedia365@gmail.com';
    }

    public static function footerText(string $locale = 'bn'): string
    {
        return $locale === 'en'
            ? (self::get('footer_text_en', 'Office: Narayanganj, Bangladesh') ?? '')
            : (self::get('footer_text_bn', 'কার্যালয়: নারায়ণগঞ্জ, বাংলাদেশ') ?? '');
    }

    public static function defaultLocale(): string
    {
        return self::get('default_locale', 'bn') === 'en' ? 'en' : 'bn';
    }
}
