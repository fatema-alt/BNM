<?php

namespace Tests\Feature;

use App\Jobs\SendNewsletterDeliveryJob;
use App\Mail\NewsletterCampaignMail;
use App\Mail\NewsletterVerificationMail;
use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\Category;
use App\Models\NewsletterCampaign;
use App\Models\NewsletterDelivery;
use App\Models\NewsletterSubscriber;
use App\Models\User;
use App\Services\Portal\NewsletterCampaignDispatchService;
use App\Services\Portal\NewsletterCampaignGeneratorService;
use App\Services\Portal\NewsletterSubscriptionService;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class NewsletterAutomationTest extends TestCase
{
    use RefreshDatabase;

    protected User $chiefEditor;

    protected User $reporter;

    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->chiefEditor = User::factory()->create(['role' => 'chief_editor']);
        $this->reporter = User::where('email', 'reporter@bangladeshnewsmedia.net')->firstOrFail();
        $this->category = Category::firstOrFail();
    }

    public function test_a_to_g_double_opt_in_verification_expiry_reuse_duplicates_and_resubscribe(): void
    {
        Mail::fake();

        // A & B: Valid subscription creates pending subscriber and queues verification email
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.70'])
            ->post('/newsletter/subscribe', [
                'email' => 'DoubleOpt@Example.COM',
                'locale' => 'en',
            ])
            ->assertRedirect()
            ->assertSessionHas('newsletter_success');

        $sub = NewsletterSubscriber::where('email', 'doubleopt@example.com')->firstOrFail();
        $this->assertSame('pending', $sub->status);
        $this->assertNotNull($sub->verification_token_hash);

        $verificationUrl = null;
        Mail::assertQueued(NewsletterVerificationMail::class, function (NewsletterVerificationMail $mail) use (&$verificationUrl) {
            $verificationUrl = $mail->verificationUrl;

            return $mail->hasTo('doubleopt@example.com');
        });
        $this->assertNotNull($verificationUrl);

        // D: GET verification displays confirmation page and does NOT activate subscriber
        $this->get($verificationUrl)->assertOk()->assertSee('Confirm Your Email Subscription');
        $this->assertSame('pending', $sub->fresh()->status);
        $this->assertNull($sub->fresh()->verified_at);

        // E: POST verification activates subscriber and records verified_at
        $this->post($verificationUrl)->assertOk()->assertSee('Subscription Confirmed');
        $sub->refresh();
        $this->assertSame('active', $sub->status);
        $this->assertNotNull($sub->verified_at);
        $this->assertNull($sub->verification_token_hash);

        // G: Reused verification token is rejected on both GET and POST
        $this->get($verificationUrl)->assertOk()->assertSee('Expired or Invalid');
        $this->post($verificationUrl)->assertOk()->assertSee('Invalid Verification Link');

        // F: Duplicate subscription for active user does not create duplicate or re-queue mail
        Mail::fake();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.71'])
            ->post('/newsletter/subscribe', ['email' => 'doubleopt@example.com'])
            ->assertRedirect();
        $this->assertSame(1, NewsletterSubscriber::where('email', 'doubleopt@example.com')->count());
        Mail::assertNothingQueued();

        // D: Expired verification token is rejected
        $expiredSub = NewsletterSubscriber::create([
            'email' => 'expired@example.com',
            'locale' => 'bn',
            'status' => 'pending',
            'verification_token_hash' => hash('sha256', 'expired-token-123'),
            'verification_expires_at' => now()->subMinute(),
            'subscribed_at' => now()->subDay(),
        ]);
        $expiredSignedUrl = URL::temporarySignedRoute('newsletter.verify', now()->addMinutes(5), [
            'subscriber' => $expiredSub->id,
            'token' => 'expired-token-123',
        ]);
        $this->get($expiredSignedUrl)->assertOk()->assertSee('Expired');
        $this->assertSame('pending', $expiredSub->fresh()->status);

        // G: Unsubscribed user can safely resubscribe with fresh pending consent
        $sub->update(['status' => 'unsubscribed', 'unsubscribed_at' => now()]);
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.72'])
            ->post('/newsletter/subscribe', ['email' => 'doubleopt@example.com', 'locale' => 'bn'])
            ->assertRedirect();
        $this->assertSame('pending', $sub->fresh()->status);
        $this->assertNull($sub->fresh()->unsubscribed_at);
        Mail::assertQueued(NewsletterVerificationMail::class);
    }

    public function test_h_i_j_preferences_and_passwordless_unsubscribe_suppress_campaigns(): void
    {
        $sub = NewsletterSubscriber::create([
            'email' => 'prefs@example.com',
            'locale' => 'bn',
            'status' => 'active',
            'verified_at' => now(),
            'subscribed_at' => now(),
        ]);

        $service = app(NewsletterSubscriptionService::class);
        $prefUrl = $service->preferencesUrl($sub);
        $unsubUrl = $service->unsubscribeUrl($sub);

        // H: Preferences saved without login via signed URL
        $this->get($prefUrl)->assertOk();
        $this->post($prefUrl, [
            'locale' => 'en',
            'frequencies' => ['weekly', 'breaking'],
            'categories' => [$this->category->id],
        ])->assertRedirect();

        $sub->refresh();
        $this->assertSame('en', $sub->locale);
        $this->assertSame(['weekly', 'breaking'], $sub->preferences['frequencies']);
        $this->assertSame([$this->category->id], $sub->preferences['categories']);

        // A: GET unsubscribe displays confirmation page and does NOT modify subscriber status
        $this->get($unsubUrl)->assertOk()->assertSee('Confirm Unsubscribe');
        $this->assertSame('active', $sub->fresh()->status);
        $this->assertNull($sub->fresh()->unsubscribed_at);

        // B & C: POST unsubscribe works immediately (including RFC 8058 One-Click) and repeated POST is safe
        $this->post($unsubUrl, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertSame('unsubscribed', $sub->fresh()->status);
        $this->assertNotNull($sub->fresh()->unsubscribed_at);

        $this->post($unsubUrl, ['List-Unsubscribe' => 'One-Click'])->assertOk();
        $this->assertSame('unsubscribed', $sub->fresh()->status);

        // J: Unsubscribed user receives no new campaigns
        Queue::fake();
        $campaign = NewsletterCampaign::create([
            'title' => 'Approved EN Campaign',
            'subject' => 'EN News',
            'locale' => 'en',
            'type' => 'weekly_digest',
            'status' => 'approved',
            'approved_by' => $this->chiefEditor->id,
            'approved_at' => now(),
            'article_ids' => [Article::published()->firstOrFail()->id],
        ]);

        app(NewsletterCampaignDispatchService::class)->dispatchCampaign($campaign);
        $this->assertSame(0, NewsletterDelivery::where('campaign_id', $campaign->id)->where('subscriber_id', $sub->id)->count());
        Queue::assertNothingPushed();
    }

    public function test_k_l_m_n_o_p_q_campaign_generation_approval_gate_scheduling_and_retries(): void
    {
        Mail::fake();

        $bnSub = NewsletterSubscriber::create([
            'email' => 'bn-active@example.com',
            'locale' => 'bn',
            'status' => 'active',
            'verified_at' => now(),
            'subscribed_at' => now(),
        ]);
        $pendingSub = NewsletterSubscriber::create([
            'email' => 'bn-pending@example.com',
            'locale' => 'bn',
            'status' => 'pending',
            'subscribed_at' => now(),
        ]);

        // K & L: AI generator selects published articles in requested locale & creates pending_approval campaign
        $generator = app(NewsletterCampaignGeneratorService::class);
        $campaign = $generator->generateDraftCampaign('bn', 'daily_digest', $this->chiefEditor->id);
        $this->assertSame('pending_approval', $campaign->status);
        $this->assertSame('bn', $campaign->locale);
        $this->assertNotEmpty($campaign->article_ids);

        // M & N: Draft and unapproved campaigns cannot be dispatched
        $dispatcher = app(NewsletterCampaignDispatchService::class);
        $this->assertFalse($dispatcher->dispatchCampaign($campaign));

        $draft = NewsletterCampaign::create([
            'title' => 'Draft',
            'subject' => 'Draft',
            'locale' => 'bn',
            'type' => 'custom',
            'status' => 'draft',
        ]);
        $this->assertFalse($dispatcher->dispatchCampaign($draft));

        // O & P: Approve & schedule due campaign -> dispatches once to active BN subscriber only
        $campaign->update([
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
            'approved_by' => $this->chiefEditor->id,
            'approved_at' => now(),
        ]);

        $this->artisan('newsletter:dispatch-campaigns')->assertExitCode(0);

        $this->assertSame('sent', $campaign->fresh()->status);
        $this->assertSame(1, NewsletterDelivery::where('campaign_id', $campaign->id)->count());
        $this->assertDatabaseHas('newsletter_deliveries', [
            'campaign_id' => $campaign->id,
            'subscriber_id' => $bnSub->id,
            'status' => 'sent',
        ]);
        $this->assertDatabaseMissing('newsletter_deliveries', [
            'campaign_id' => $campaign->id,
            'subscriber_id' => $pendingSub->id,
        ]);

        Mail::assertSent(NewsletterCampaignMail::class, 1);

        // Repeated run does not duplicate deliveries
        $this->artisan('newsletter:dispatch-campaigns')->assertExitCode(0);
        $this->assertSame(1, NewsletterDelivery::where('campaign_id', $campaign->id)->count());

        // Q: Failed delivery can be retried safely
        $delivery = NewsletterDelivery::where('campaign_id', $campaign->id)->firstOrFail();
        $delivery->update(['status' => 'failed', 'error_message' => 'SMTP timeout']);
        (new SendNewsletterDeliveryJob($delivery->id))->handle();
        $this->assertSame('sent', $delivery->fresh()->status);
        Mail::assertSent(NewsletterCampaignMail::class, 2);
    }

    public function test_r_s_bounce_webhook_suppression_backfill_and_admin_rbac(): void
    {
        // R: Signed webhook marks delivery bounced and suppresses subscriber
        config(['services.newsletter.webhook_secret' => 'test-webhook-secret']);

        $sub = NewsletterSubscriber::create([
            'email' => 'bounce@example.com',
            'locale' => 'bn',
            'status' => 'active',
            'verified_at' => now(),
            'subscribed_at' => now(),
        ]);
        $campaign = NewsletterCampaign::create([
            'title' => 'Webhook Test',
            'subject' => 'Webhook Subject',
            'locale' => 'bn',
            'type' => 'custom',
            'status' => 'sent',
            'approved_by' => $this->chiefEditor->id,
            'approved_at' => now(),
        ]);
        $delivery = NewsletterDelivery::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $sub->id,
            'status' => 'sent',
        ]);

        $payload = json_encode(['event' => 'bounced', 'delivery_id' => $delivery->id, 'event_id' => 'evt-1']);
        $ts = now()->timestamp;
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'test-webhook-secret');

        // K: Invalid signature and stale timestamp rejected (403)
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => 'invalid-sig',
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertForbidden();

        $staleTs = $ts - 600;
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => hash_hmac('sha256', "{$staleTs}.{$payload}", 'test-webhook-secret'),
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $staleTs,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertForbidden();

        // J: Valid raw payload + timestamp-bound signature accepted
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $this->assertSame('bounced', $delivery->fresh()->status);
        $this->assertSame('bounced', $sub->fresh()->status);
        $this->assertSame(1, $campaign->fresh()->bounced_count);

        // L: Duplicate webhook event does NOT duplicate campaign counters
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();
        $this->assertSame(1, $campaign->fresh()->bounced_count);

        // H & I: Legacy backfill does NOT invent consent/verification timestamps and excludes pending from campaigns
        AiNewsSetting::setValue('newsletter_subscribers', json_encode(['legacy1@example.com', 'bounce@example.com', 'not-valid']));
        $this->artisan('newsletter:backfill-subscribers')->assertExitCode(0);
        $legacySub = NewsletterSubscriber::where('email', 'legacy1@example.com')->firstOrFail();
        $this->assertSame('pending', $legacySub->status);
        $this->assertSame('json_backfill', $legacySub->source);
        $this->assertNull($legacySub->verified_at);
        $this->assertNull($legacySub->consented_at);
        $this->assertSame('bounced', $sub->fresh()->status);

        // M: Uncertain delivery is never blindly resent
        Mail::fake();
        $uncertainDelivery = NewsletterDelivery::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $legacySub->id,
            'status' => 'uncertain',
            'idempotency_key' => hash('sha256', "campaign:{$campaign->id}:subscriber:{$legacySub->id}"),
        ]);
        (new SendNewsletterDeliveryJob($uncertainDelivery->id))->handle();
        Mail::assertNothingSent();
        $this->assertSame('uncertain', $uncertainDelivery->fresh()->status);

        // RBAC: reporter blocked from campaigns, chief_editor allowed
        $this->actingAs($this->reporter)->get('/admin/newsletter-campaigns')->assertForbidden();
        \Livewire\Livewire::actingAs($this->chiefEditor)
            ->test(\App\Filament\Resources\NewsletterCampaignResource\Pages\ManageNewsletterCampaigns::class)
            ->assertOk();
    }

    public function test_sprint_6c_timestamp_bound_hmac_durable_dedup_and_separate_message_ids(): void
    {
        config(['services.newsletter.webhook_secret' => 'test-webhook-secret']);

        $sub = NewsletterSubscriber::create([
            'email' => 'durable@example.com',
            'locale' => 'bn',
            'status' => 'active',
            'verified_at' => now(),
            'subscribed_at' => now(),
        ]);
        $campaign = NewsletterCampaign::create([
            'title' => 'Durable Webhook Campaign',
            'subject' => 'Subject',
            'locale' => 'bn',
            'type' => 'custom',
            'status' => 'sent',
            'approved_by' => $this->chiefEditor->id,
            'approved_at' => now(),
            'article_ids' => [Article::published()->firstOrFail()->id],
        ]);

        // H: SendNewsletterDeliveryJob keeps provider_message_id null on standard SMTP/Mail::fake()
        Mail::fake();
        $delivery = NewsletterDelivery::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => $sub->id,
            'status' => 'queued',
            'idempotency_key' => hash('sha256', "campaign:{$campaign->id}:subscriber:{$sub->id}"),
        ]);
        (new SendNewsletterDeliveryJob($delivery->id))->handle();
        $this->assertSame('sent', $delivery->fresh()->status);
        $this->assertNull($delivery->fresh()->provider_message_id);

        $ts = now()->timestamp;
        $payload = json_encode(['event' => 'delivered', 'delivery_id' => $delivery->id, 'event_id' => 'evt-durable-1']);
        $sig = hash_hmac('sha256', "{$ts}.{$payload}", 'test-webhook-secret');

        // B: Modified timestamp rejected (403)
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) ($ts + 1),
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertForbidden();

        // C: Modified payload rejected (403)
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload . ' ')->assertForbidden();

        // Missing timestamp rejected (403)
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertForbidden();

        // A: Valid timestamp-bound HMAC accepted
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJson(['ok' => true, 'deduplicated' => false]);

        $this->assertSame('delivered', $delivery->fresh()->status);
        $this->assertSame(1, $campaign->fresh()->delivered_count);

        // F: Duplicate webhook after Cache::flush() is STILL deduplicated by DB unique constraint
        \Illuminate\Support\Facades\Cache::flush();
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $sig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk()->assertJson(['ok' => true, 'deduplicated' => true]);

        $this->assertSame(1, $campaign->fresh()->delivered_count);

        // G: Queued delivery cannot transition directly to delivered
        $queuedDelivery = NewsletterDelivery::create([
            'campaign_id' => $campaign->id,
            'subscriber_id' => NewsletterSubscriber::create([
                'email' => 'queued-only@example.com',
                'locale' => 'bn',
                'status' => 'active',
                'verified_at' => now(),
                'subscribed_at' => now(),
            ])->id,
            'status' => 'queued',
            'idempotency_key' => hash('sha256', "campaign:{$campaign->id}:queued-only"),
        ]);
        $qPayload = json_encode(['event' => 'delivered', 'delivery_id' => $queuedDelivery->id, 'event_id' => 'evt-queued-1']);
        $qSig = hash_hmac('sha256', "{$ts}.{$qPayload}", 'test-webhook-secret');
        $this->call('POST', '/newsletter/webhooks/delivery', [], [], [], [
            'HTTP_X_BNM_WEBHOOK_SIGNATURE' => $qSig,
            'HTTP_X_BNM_WEBHOOK_TIMESTAMP' => (string) $ts,
            'CONTENT_TYPE' => 'application/json',
        ], $qPayload)->assertOk();

        $this->assertSame('queued', $queuedDelivery->fresh()->status);
        $this->assertSame(1, $campaign->fresh()->delivered_count);
    }
}
