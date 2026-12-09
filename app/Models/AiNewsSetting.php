<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class AiNewsSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function isEnabled(): bool
    {
        return Cache::remember('ai_newsroom_enabled', 60, function (): bool {
            if (! Schema::hasTable('ai_news_settings')) {
                return true;
            }

            $val = static::where('key', 'ai_newsroom_enabled')->value('value');

            return $val === null ? true : $val === '1';
        });
    }

    public static function setEnabled(bool $enabled): void
    {
        if (Schema::hasTable('ai_news_settings')) {
            static::updateOrCreate(
                ['key' => 'ai_newsroom_enabled'],
                ['value' => $enabled ? '1' : '0']
            );
        }

        Cache::forget('ai_newsroom_enabled');
    }

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return Cache::remember("bnm_setting:{$key}", 300, function () use ($key, $default): ?string {
            if (! Schema::hasTable('ai_news_settings')) {
                return $default;
            }

            return static::where('key', $key)->value('value') ?? $default;
        });
    }

    public static function setValue(string $key, ?string $value): void
    {
        if (Schema::hasTable('ai_news_settings')) {
            static::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        Cache::forget("bnm_setting:{$key}");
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
