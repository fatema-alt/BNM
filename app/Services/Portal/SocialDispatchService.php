<?php

namespace App\Services\Portal;

use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\SocialPost;
use Illuminate\Support\Facades\Http;

class SocialDispatchService
{
    public function renderTemplate(string $platform, Article $article): string
    {
        $default = "{title}\n\n{excerpt}\n\n{url}";
        $template = AiNewsSetting::getValue("social_template_{$platform}", $default) ?: $default;

        return strtr($template, [
            '{title}' => $article->title,
            '{excerpt}' => (string) ($article->excerpt ?? ''),
            '{url}' => $article->localizedUrl(),
            '{category}' => $article->category?->label($article->locale) ?? '',
        ]);
    }

    public function dispatch(SocialPost $post): bool
    {
        try {
            return match ($post->platform) {
                'telegram' => $this->sendTelegram($post),
                'whatsapp' => $this->sendWhatsApp($post),
                'facebook' => $this->sendFacebook($post),
                default => $this->markQueued($post),
            };
        } catch (\Throwable $e) {
            $post->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function sendTelegram(SocialPost $post): bool
    {
        $token = AiNewsSetting::getEncrypted('telegram_bot_token');
        $chatId = AiNewsSetting::getValue('telegram_channel_id');
        if (! $token || ! $chatId) {
            return $this->markFailed($post, 'Telegram bot token or channel ID not configured.');
        }

        $res = Http::timeout(10)->post("https://api.telegram.org/bot{$token}/sendMessage", [
            'chat_id' => $chatId,
            'text' => $post->message,
            'disable_web_page_preview' => false,
        ]);

        if ($res->successful()) {
            $post->update(['status' => 'published', 'published_at' => now(), 'error_message' => null]);

            return true;
        }

        return $this->markFailed($post, 'Telegram HTTP ' . $res->status());
    }

    protected function sendWhatsApp(SocialPost $post): bool
    {
        $token = AiNewsSetting::getEncrypted('whatsapp_access_token');
        $phoneId = AiNewsSetting::getValue('whatsapp_phone_number_id');
        $to = AiNewsSetting::getValue('whatsapp_channel_to');
        if (! $token || ! $phoneId || ! $to) {
            return $this->markFailed($post, 'WhatsApp Cloud API credentials not configured.');
        }

        $res = Http::withToken($token)->timeout(10)->post("https://graph.facebook.com/v19.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $post->message],
        ]);

        if ($res->successful()) {
            $post->update(['status' => 'published', 'published_at' => now(), 'error_message' => null]);

            return true;
        }

        return $this->markFailed($post, 'WhatsApp HTTP ' . $res->status());
    }

    protected function sendFacebook(SocialPost $post): bool
    {
        $pageId = AiNewsSetting::getValue('fb_page_id');
        $token = AiNewsSetting::getEncrypted('fb_page_access_token');
        if (! $pageId || ! $token) {
            return $this->markFailed($post, 'Facebook Page ID or token not configured.');
        }

        $res = Http::timeout(10)->post("https://graph.facebook.com/v19.0/{$pageId}/feed", [
            'message' => $post->message,
            'link' => $post->target_url,
            'access_token' => $token,
        ]);

        if ($res->successful()) {
            $post->update(['status' => 'published', 'published_at' => now(), 'error_message' => null]);

            return true;
        }

        return $this->markFailed($post, 'Facebook HTTP ' . $res->status());
    }

    protected function markQueued(SocialPost $post): bool
    {
        $post->update(['status' => 'published', 'published_at' => now(), 'error_message' => null]);

        return true;
    }

    protected function markFailed(SocialPost $post, string $reason): bool
    {
        $post->update(['status' => 'failed', 'error_message' => $reason]);

        return false;
    }
}
