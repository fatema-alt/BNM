<?php

namespace App\Services\Distribution;

use App\Models\AiNewsSetting;
use App\Models\Article;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class OneSignalService
{
    public function sendArticleNotification(Article $article, bool $force = false): bool
    {
        if (! $force && AiNewsSetting::getValue('onesignal_enabled', '0') !== '1') {
            return false;
        }

        if (! $force && AiNewsSetting::getValue('onesignal_breaking_only', '0') === '1' && ! $article->is_breaking) {
            return false;
        }

        $appId = AiNewsSetting::getValue('onesignal_app_id');
        $restKey = AiNewsSetting::getEncrypted('onesignal_rest_api_key');

        if (blank($appId) || blank($restKey)) {
            return false;
        }

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => 'Key ' . $restKey,
                    'Content-Type' => 'application/json',
                ])
                ->post('https://api.onesignal.com/notifications', [
                    'app_id' => $appId,
                    'included_segments' => ['All'],
                    'headings' => ['en' => $article->title],
                    'contents' => ['en' => Str::limit((string) ($article->excerpt ?: strip_tags($article->body)), 140)],
                    'url' => $article->localizedUrl(),
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('OneSignal push failed: ' . $e->getMessage());

            return false;
        }
    }
}
