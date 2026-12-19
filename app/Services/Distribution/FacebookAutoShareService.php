<?php

namespace App\Services\Distribution;

use App\Models\AiNewsSetting;
use App\Models\Article;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class FacebookAutoShareService
{
    public function shareArticle(Article $article, bool $force = false): bool
    {
        if (! $force && AiNewsSetting::getValue('fb_auto_share_enabled', '0') !== '1') {
            return false;
        }

        $pageId = AiNewsSetting::getValue('fb_page_id');
        $pageToken = AiNewsSetting::getEncrypted('fb_page_access_token');

        if (blank($pageId) || blank($pageToken)) {
            return false;
        }

        $message = $article->title;
        if (filled($article->excerpt)) {
            $message .= "\n\n" . Str::limit($article->excerpt, 240);
        }

        try {
            $version = config('services.facebook.graph_version', 'v24.0');
            $response = Http::timeout(15)
                ->asForm()
                ->post("https://graph.facebook.com/{$version}/{$pageId}/feed", [
                    'message' => $message,
                    'link' => $article->localizedUrl(),
                    'access_token' => $pageToken,
                ]);

            return $response->successful();
        } catch (\Throwable $e) {
            Log::warning('Facebook Page auto-share failed: ' . $e->getMessage());

            return false;
        }
    }
}
