<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class AiNewsSetting extends Model
{
    protected $fillable = ['key', 'value'];

    /** @var array<string, ?string>|null */
    private static ?array $memoryCache = null;

    public static function clearMemoryCache(): void
    {
        self::$memoryCache = null;
        Cache::forget('bnm_settings:map');
    }

    public static function isEnabled(): bool
    {
        $val = static::getValue('ai_newsroom_enabled');

        return $val === null ? true : $val === '1';
    }

    public static function setEnabled(bool $enabled): void
    {
        static::setValue('ai_newsroom_enabled', $enabled ? '1' : '0');
        Cache::forget('ai_newsroom_enabled');
    }

    public static function isSportsOnly(): bool
    {
        return static::getValue('sports_only_mode', '0') === '1';
    }

    public static function setSportsOnly(bool $enabled): void
    {
        static::setValue('sports_only_mode', $enabled ? '1' : '0');
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        if (self::$memoryCache === null) {
            self::$memoryCache = Cache::remember('bnm_settings:map', 300, function (): array {
                if (! Schema::hasTable('ai_news_settings')) {
                    return [];
                }

                return static::query()->pluck('value', 'key')->all();
            });
        }

        return self::$memoryCache[$key] ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (Schema::hasTable('ai_news_settings')) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget("bnm_setting:{$key}");
        static::clearMemoryCache();
    }

    public static function setEncrypted(string $key, ?string $value): void
    {
        $encrypted = filled($value) ? Crypt::encryptString($value) : null;
        static::setValue($key, $encrypted);
    }

    public static function getEncrypted(string $key): ?string
    {
        $raw = static::getValue($key);
        if (blank($raw)) {
            return null;
        }

        try {
            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return null;
        }
    }
}
