<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\NewsletterWebhookEvent;
use App\Services\Portal\BnmWebhookAdapter;
use App\Services\Portal\NewsletterSubscriptionService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class NewsletterController extends Controller
{
    public function __construct(
        private readonly NewsletterSubscriptionService $subscriptionService,
        private readonly BnmWebhookAdapter $webhookAdapter,
    ) {}

    public function showVerifyConfirmation(Request $request, NewsletterSubscriber $subscriber): View
    {
        $token = (string) $request->query('token', '');
        $isValid = $request->hasValidSignature()
            && filled($subscriber->verification_token_hash)
            && hash_equals($subscriber->verification_token_hash, hash('sha256', $token))
            && $subscriber->verification_expires_at !== null
            && $subscriber->verification_expires_at->isFuture();

        if (! $isValid) {
            return view('portal.newsletter-status', [
                'locale' => $subscriber->locale ?? 'bn',
                'status' => 'expired',
                'title' => 'Verification Link Expired or Invalid',
                'message' => 'This verification link has expired, been used, or is invalid. Please request a new confirmation email.',
                'navCategories' => $this->navCategories(),
                'allCategories' => $this->allCategories(),
            ]);
        }

        // GET never activates the subscriber (prevents email scanner prefetch activation)
        return view('portal.newsletter-confirm-verify', [
            'locale' => $subscriber->locale ?? 'bn',
            'confirmUrl' => $request->fullUrl(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function confirmVerify(Request $request, NewsletterSubscriber $subscriber): View
    {
        if (! $request->hasValidSignature()) {
            return view('portal.newsletter-status', [
                'locale' => $subscriber->locale ?? 'bn',
                'status' => 'expired',
                'title' => 'Verification Link Expired or Invalid',
                'message' => 'This verification link has expired or is invalid. Please request a new confirmation email.',
                'navCategories' => $this->navCategories(),
                'allCategories' => $this->allCategories(),
            ]);
        }

        $token = (string) $request->query('token', '');
        $outcome = $this->subscriptionService->verifyToken($subscriber, $token);

        return view('portal.newsletter-status', [
            'locale' => $subscriber->locale ?? 'bn',
            'status' => $outcome,
            'preferencesUrl' => $outcome === 'verified' ? $this->subscriptionService->preferencesUrl($subscriber) : null,
            'title' => match ($outcome) {
                'verified' => 'Subscription Confirmed',
                'expired' => 'Verification Link Expired',
                default => 'Invalid Verification Link',
            },
            'message' => match ($outcome) {
                'verified' => 'Thank you! Your email is now verified and your Bangladesh News Media newsletter subscription is active.',
                'expired' => 'This verification link has expired. Please submit your email again to receive a fresh link.',
                default => 'This verification link is invalid or has already been used.',
            },
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function resend(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email:rfc', 'max:180'],
        ]);

        $this->subscriptionService->resendVerification($data['email']);

        return back()->with('newsletter_success', 'If your email is pending verification, a new confirmation link has been sent.');
    }

    public function preferences(Request $request, NewsletterSubscriber $subscriber): View
    {
        abort_unless($request->hasValidSignature(), 403);

        return view('portal.newsletter-preferences', [
            'locale' => $subscriber->locale ?? 'bn',
            'subscriber' => $subscriber,
            'categories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
            'updateUrl' => $request->fullUrl(),
            'unsubscribeUrl' => $this->subscriptionService->unsubscribeUrl($subscriber),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function updatePreferences(Request $request, NewsletterSubscriber $subscriber)
    {
        abort_unless($request->hasValidSignature(), 403);

        $data = $request->validate([
            'locale' => ['required', 'in:bn,en'],
            'frequencies' => ['nullable', 'array'],
            'frequencies.*' => ['in:daily,weekly,breaking'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:categories,id'],
        ]);

        $this->subscriptionService->updatePreferences(
            $subscriber,
            $data['locale'],
            $data['frequencies'] ?? [],
            $data['categories'] ?? [],
        );

        return back()->with('preferences_saved', 'Your newsletter preferences have been updated.');
    }

    public function showUnsubscribeConfirmation(Request $request, NewsletterSubscriber $subscriber): View
    {
        abort_unless($request->hasValidSignature(), 403);

        // GET never modifies subscriber status
        return view('portal.newsletter-confirm-unsubscribe', [
            'locale' => $subscriber->locale ?? 'bn',
            'confirmUrl' => $request->fullUrl(),
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function confirmUnsubscribe(Request $request, NewsletterSubscriber $subscriber): View|Response
    {
        abort_unless($request->hasValidSignature(), 403);

        $this->subscriptionService->unsubscribe($subscriber);

        if ($request->input('List-Unsubscribe') === 'One-Click' || $request->expectsJson() || ! $request->hasSession()) {
            return response('Unsubscribed', 200);
        }

        return view('portal.newsletter-status', [
            'locale' => $subscriber->locale ?? 'bn',
            'status' => 'unsubscribed',
            'title' => 'Unsubscribed',
            'message' => 'You have been unsubscribed from Bangladesh News Media newsletters immediately.',
            'navCategories' => $this->navCategories(),
            'allCategories' => $this->allCategories(),
        ]);
    }

    public function webhook(Request $request): JsonResponse
    {
        $secret = (string) config('services.newsletter.webhook_secret', '');
        if ($secret === '') {
            return response()->json(['message' => 'Webhook not configured'], 503);
        }

        if (! $this->webhookAdapter->verifySignature($request, $secret)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $data = $this->webhookAdapter->normalizePayload($request);
        $timestamp = (string) $request->header('X-BNM-Webhook-Timestamp', '');
        $eventKey = ! empty($data['event_id'])
            ? 'evt:' . $data['event_id']
            : 'hash:' . hash('sha256', "{$timestamp}." . $request->getContent());

        // Optional fast-path cache check; durable uniqueness is enforced by DB transaction below
        if (Cache::has("nl_webhook_seen:{$eventKey}")) {
            return response()->json(['ok' => true, 'deduplicated' => true]);
        }

        $allowedTransitions = [
            'sent' => ['delivered', 'bounced', 'complained'],
            'uncertain' => ['delivered', 'bounced', 'complained'],
            'delivered' => ['bounced', 'complained'],
            'failed' => ['bounced', 'complained'],
        ];

        $deduplicated = false;

        try {
            DB::transaction(function () use ($data, $eventKey, $allowedTransitions) {
                NewsletterWebhookEvent::create([
                    'provider' => 'bnm',
                    'event_key' => $eventKey,
                    'event_type' => $data['event'],
                    'delivery_id' => $data['delivery_id'],
                    'processed_at' => now(),
                ]);

                $delivery = null;
                if ($data['delivery_id'] !== null) {
                    $delivery = NewsletterDelivery::with(['campaign', 'subscriber'])->find($data['delivery_id']);
                } elseif ($data['provider_message_id'] !== null) {
                    $delivery = NewsletterDelivery::with(['campaign', 'subscriber'])
                        ->where('provider_message_id', $data['provider_message_id'])
                        ->first();
                }

                if ($delivery) {
                    $event = $data['event'];
                    $allowed = $allowedTransitions[$delivery->status] ?? [];
                    if (in_array($event, $allowed, true)) {
                        $delivery->update([
                            'status' => $event,
                            "{$event}_at" => now(),
                        ]);

                        if ($delivery->campaign) {
                            $delivery->campaign->increment("{$event}_count");
                        }

                        if ($delivery->subscriber && in_array($event, ['bounced', 'complained'], true)) {
                            $delivery->subscriber->update([
                                'status' => $event === 'bounced' ? 'bounced' : 'suppressed',
                            ]);
                        }
                    }
                } elseif ($data['email'] !== null && in_array($data['event'], ['bounced', 'complained'], true)) {
                    NewsletterSubscriber::where('email', $data['email'])
                        ->update(['status' => $data['event'] === 'bounced' ? 'bounced' : 'suppressed']);
                }
            });
        } catch (QueryException) {
            // Unique constraint violation on newsletter_webhook_events.event_key -> safe idempotent dedup
            $deduplicated = true;
        }

        Cache::put("nl_webhook_seen:{$eventKey}", true, 86400);

        return response()->json(['ok' => true, 'deduplicated' => $deduplicated]);
    }

    protected function navCategories()
    {
        return Category::where('is_active', true)->where('show_in_nav', true)->orderBy('sort_order')->get();
    }

    protected function allCategories()
    {
        return Category::where('is_active', true)->orderBy('sort_order')->get();
    }
}
