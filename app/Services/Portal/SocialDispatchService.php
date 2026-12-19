<?php

namespace App\Services\Portal;

use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\SocialPost;
use Carbon\Carbon;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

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
        // Only approved, scheduled, pending, or atomically-claimed publishing posts may dispatch
        if (! in_array($post->status, ['approved', 'scheduled', 'pending', 'publishing'], true)) {
            return false;
        }

        if ($post->attempts >= ($post->max_attempts ?: 3)) {
            $post->update([
                'status' => 'permanently_failed',
                'error_message' => $post->error_message ?: 'Maximum retry attempts reached.',
            ]);

            return false;
        }

        try {
            return match ($post->platform) {
                'telegram' => $this->sendTelegram($post),
                'whatsapp' => $this->sendWhatsApp($post),
                'facebook' => $this->sendFacebook($post),
                default => $this->markPublished($post),
            };
        } catch (\Throwable $e) {
            return $this->markFailed($post, Str::limit($e->getMessage(), 250));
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
            return $this->markPublished($post, (string) ($res->json('result.message_id') ?? ''));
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

        $res = Http::withToken($token)->timeout(10)->post("https://graph.facebook.com/v21.0/{$phoneId}/messages", [
            'messaging_product' => 'whatsapp',
            'to' => $to,
            'type' => 'text',
            'text' => ['body' => $post->message],
        ]);

        if ($res->successful()) {
            return $this->markPublished($post, (string) ($res->json('messages.0.id') ?? ''));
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

        $version = config('services.facebook.graph_version', 'v24.0');

        $usePhotoEndpoint = filled($post->image_url)
            && Str::startsWith((string) $post->image_url, ['http://', 'https://'])
            && ! Str::endsWith(Str::lower((string) parse_url((string) $post->image_url, PHP_URL_PATH)), '.svg');

        try {
            if ($usePhotoEndpoint) {
                $caption = $post->message;
                if (filled($post->target_url) && ! str_contains($caption, (string) $post->target_url)) {
                    $caption .= "\n\n" . $post->target_url;
                }

                $res = Http::timeout(15)->asForm()->post("https://graph.facebook.com/{$version}/{$pageId}/photos", [
                    'url' => $post->image_url,
                    'caption' => $caption,
                    'access_token' => $token,
                ]);
            } else {
                $res = Http::timeout(15)->asForm()->post("https://graph.facebook.com/{$version}/{$pageId}/feed", [
                    'message' => $post->message,
                    'link' => $post->target_url,
                    'access_token' => $token,
                ]);
            }
        } catch (ConnectionException) {
            return $this->markUncertain($post, 'Facebook request timed out; delivery outcome uncertain. Reconcile before retrying.');
        }

        if ($res->successful()) {
            if ($usePhotoEndpoint) {
                $photoId = (string) ($res->json('id') ?? '');
                $postId = (string) ($res->json('post_id') ?? $photoId);

                return $this->markPublished($post, $postId, $photoId);
            }

            return $this->markPublished($post, (string) ($res->json('id') ?? ''));
        }

        $fbCode = (int) ($res->json('error.code') ?? 0);
        if ($fbCode === 190) {
            return $this->markFailed($post, 'Facebook access token expired or invalid (code 190).');
        }
        if ($res->status() === 403 || in_array($fbCode, [10, 200, 299], true)) {
            return $this->markFailed($post, "Facebook permission denied (code {$fbCode}): verify pages_manage_posts, pages_read_engagement, and CREATE_CONTENT task.");
        }
        if ($res->status() === 429 || in_array($fbCode, [4, 17, 32, 613], true)) {
            return $this->markFailed($post, 'Facebook API rate limit reached; retry later.');
        }

        return $this->markFailed($post, 'Facebook HTTP ' . $res->status());
    }

    /**
     * Safely reconcile an uncertain Facebook delivery against recent Page feed posts.
     *
     * @return string 'reconciled_published' | 'not_found' | 'ambiguous' | 'error'
     */
    public function reconcileFacebookPost(SocialPost $post): string
    {
        if ($post->platform !== 'facebook') {
            return 'error';
        }

        $pageId = AiNewsSetting::getValue('fb_page_id');
        $token = AiNewsSetting::getEncrypted('fb_page_access_token');
        if (blank($pageId) || blank($token)) {
            return 'error';
        }

        $version = config('services.facebook.graph_version', 'v24.0');

        try {
            $res = Http::timeout(10)->get("https://graph.facebook.com/{$version}/{$pageId}/feed", [
                'fields' => 'id,message,permalink_url,created_time,is_published,attachments{unshimmed_url,url}',
                'limit' => 20,
                'access_token' => $token,
            ]);

            if (! $res->successful()) {
                return 'error';
            }

            $needle = Str::limit(trim((string) $post->message), 80, '');
            $targetUrl = trim((string) $post->target_url);
            $attemptAt = $post->last_attempt_at ?? $post->updated_at;
            $matches = [];

            foreach ((array) $res->json('data', []) as $item) {
                $fbId = (string) ($item['id'] ?? '');
                if ($fbId === '') {
                    continue;
                }

                // 1. Must be published (is_published = true)
                if (array_key_exists('is_published', $item) && $item['is_published'] !== true) {
                    continue;
                }

                // 2. Check created_time window against original dispatch attempt
                $createdAt = null;
                if (! empty($item['created_time']) && $attemptAt !== null) {
                    try {
                        $createdAt = Carbon::parse((string) $item['created_time']);
                        if (
                            $createdAt->lt($attemptAt->copy()->subMinutes(5))
                            || $createdAt->gt($attemptAt->copy()->addMinutes(10))
                        ) {
                            continue;
                        }
                    } catch (\Throwable) {
                        continue;
                    }
                }

                // 3. Compare generated caption
                $fbMsg = trim((string) ($item['message'] ?? ''));
                if ($needle !== '' && ! str_contains($fbMsg, $needle)) {
                    continue;
                }

                // 4. Compare canonical article URL (message or attachment URLs)
                if ($targetUrl !== '') {
                    $attachmentUrls = [];
                    foreach ((array) ($item['attachments']['data'] ?? []) as $att) {
                        if (! empty($att['unshimmed_url'])) {
                            $attachmentUrls[] = (string) $att['unshimmed_url'];
                        }
                        if (! empty($att['url'])) {
                            $attachmentUrls[] = (string) $att['url'];
                        }
                    }

                    $urlMatched = str_contains($fbMsg, $targetUrl)
                        || in_array($targetUrl, $attachmentUrls, true);

                    if (! $urlMatched) {
                        continue;
                    }
                }

                $matches[] = [
                    'id' => $fbId,
                    'created_at' => $createdAt,
                ];
            }

            if (count($matches) === 0) {
                return 'not_found';
            }

            if (count($matches) > 1) {
                $post->update([
                    'error_message' => 'Reconciliation inconclusive: multiple matching posts found on Facebook Page.',
                ]);

                return 'ambiguous';
            }

            $post->update([
                'status' => 'published',
                'published_at' => $post->published_at ?? $matches[0]['created_at'] ?? now(),
                'provider_post_id' => $matches[0]['id'],
                'error_message' => null,
            ]);

            return 'reconciled_published';
        } catch (\Throwable) {
            return 'error';
        }
    }

    public function fetchFacebookMetrics(SocialPost $post): bool
    {
        if ($post->platform !== 'facebook' || blank($post->provider_post_id)) {
            return false;
        }

        $token = AiNewsSetting::getEncrypted('fb_page_access_token');
        if (blank($token)) {
            return false;
        }

        $version = config('services.facebook.graph_version', 'v24.0');

        try {
            $res = Http::timeout(10)->get("https://graph.facebook.com/{$version}/{$post->provider_post_id}", [
                'fields' => 'shares,reactions.summary(total_count),comments.summary(total_count)',
                'access_token' => $token,
            ]);

            if (! $res->successful()) {
                return false;
            }

            $post->update([
                'metrics' => [
                    'reactions' => (int) ($res->json('reactions.summary.total_count') ?? 0),
                    'comments' => (int) ($res->json('comments.summary.total_count') ?? 0),
                    'shares' => (int) ($res->json('shares.count') ?? 0),
                    'synced_at' => now()->toIso8601String(),
                ],
            ]);

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    protected function markPublished(SocialPost $post, string $providerPostId = '', string $providerPhotoId = ''): bool
    {
        $post->update([
            'status' => 'published',
            'published_at' => now(),
            'last_attempt_at' => now(),
            'attempts' => $post->attempts + 1,
            'provider_post_id' => $providerPostId !== '' ? $providerPostId : $post->provider_post_id,
            'provider_photo_id' => $providerPhotoId !== '' ? $providerPhotoId : $post->provider_photo_id,
            'error_message' => null,
        ]);

        return true;
    }

    protected function markUncertain(SocialPost $post, string $reason): bool
    {
        $post->update([
            'status' => 'uncertain',
            'attempts' => $post->attempts + 1,
            'last_attempt_at' => now(),
            'error_message' => $reason,
        ]);

        return false;
    }

    protected function markFailed(SocialPost $post, string $reason): bool
    {
        $attempts = $post->attempts + 1;
        $max = $post->max_attempts ?: 3;

        $post->update([
            'status' => $attempts >= $max ? 'permanently_failed' : 'failed',
            'attempts' => $attempts,
            'last_attempt_at' => now(),
            'error_message' => $reason,
        ]);

        return false;
    }
}
