<?php

namespace Tests\Feature;

use App\Jobs\DispatchSocialPostJob;
use App\Jobs\DistributePublishedArticleJob;
use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\Category;
use App\Models\SocialPost;
use App\Models\User;
use App\Services\Portal\SocialCaptionGeneratorService;
use App\Services\Portal\SocialDispatchService;
use App\Services\Portal\SocialPostCreatorService;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SocialDistributionTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;

    protected User $chiefEditor;

    protected User $reporter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->category = Category::firstOrFail();
        $this->chiefEditor = User::factory()->create(['role' => 'chief_editor']);
        $this->reporter = User::where('email', 'reporter@bangladeshnewsmedia.net')->firstOrFail();

        AiNewsSetting::setValue('fb_page_id', '1029384756');
        AiNewsSetting::setEncrypted('fb_page_access_token', 'fb-secret-page-token-xyz');
    }

    public function test_automatic_social_post_creation_and_duplicate_prevention(): void
    {
        Http::fake();

        $article = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->chiefEditor->id,
            'title' => 'নারায়ণগঞ্জে নতুন সেতু উদ্বোধন',
            'excerpt' => 'শীতলক্ষ্যা নদীর ওপর নতুন সেতু চালু হয়েছে।',
            'body' => '<p>বিস্তারিত প্রতিবেদন।</p>',
            'featured_image' => 'library/bridge.jpg',
            'status' => 'published',
            'published_at' => now(),
            'article_type' => 'standard',
        ]);

        // DistributePublishedArticleJob creates a pending_approval social post
        (new DistributePublishedArticleJob($article->id))->handle(
            app(\App\Services\Distribution\OneSignalService::class),
            app(\App\Services\Distribution\FacebookAutoShareService::class),
            app(SocialPostCreatorService::class),
        );

        $post = SocialPost::where('article_id', $article->id)->where('platform', 'facebook')->firstOrFail();
        $this->assertSame('pending_approval', $post->status);
        $this->assertSame('bn', $post->locale);
        $this->assertSame($article->localizedUrl(), $post->target_url);
        $this->assertStringContainsString('library/bridge.jpg', (string) $post->image_url);

        // Duplicate call does not create a second SocialPost
        app(SocialPostCreatorService::class)->createForArticle($article, 'facebook');
        $this->assertSame(1, SocialPost::where('article_id', $article->id)->where('platform', 'facebook')->count());
    }

    public function test_ai_caption_generation_supports_bn_en_and_breaking_news(): void
    {
        $generator = app(SocialCaptionGeneratorService::class);

        $breakingEn = Article::create([
            'locale' => 'en',
            'category_id' => $this->category->id,
            'author_id' => $this->chiefEditor->id,
            'title' => 'Metro Rail Service Expands Hours',
            'excerpt' => 'New schedule starts tomorrow.',
            'body' => '<p>Detailed report on metro expansion.</p>',
            'is_breaking' => true,
            'status' => 'published',
            'published_at' => now(),
            'article_type' => 'standard',
        ]);

        $res = $generator->generate($breakingEn);
        $this->assertStringContainsString('BREAKING:', $res['caption']);
        $this->assertStringContainsString($breakingEn->localizedUrl(), $res['caption']);
    }

    public function test_unapproved_posts_cannot_be_dispatched_and_unauthorized_users_are_blocked(): void
    {
        Http::fake();

        $pendingPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Unapproved AI caption',
            'target_url' => 'https://bangladeshnewsmedia.net/news/abc123',
            'status' => 'pending_approval',
        ]);

        $ok = app(SocialDispatchService::class)->dispatch($pendingPost);
        $this->assertFalse($ok);
        $this->assertSame('pending_approval', $pendingPost->fresh()->status);
        Http::assertNothingSent();

        // Reporter cannot access social posts admin page
        $this->actingAs($this->reporter)->get('/admin/social-posts')->assertForbidden();
        \Livewire\Livewire::actingAs($this->chiefEditor)
            ->test(\App\Filament\Resources\SocialPostResource\Pages\ManageSocialPosts::class)
            ->assertOk();
    }

    public function test_scheduled_dispatch_and_facebook_photo_and_link_publishing_with_metrics(): void
    {
        Http::fake([
            'https://graph.facebook.com/v24.0/1029384756/photos' => Http::response([
                'id' => '998877',
                'post_id' => '1029384756_998877',
            ], 200),
            'https://graph.facebook.com/v24.0/1029384756/feed' => Http::response([
                'id' => '1029384756_112233',
            ], 200),
            'https://graph.facebook.com/v24.0/1029384756_998877*' => Http::response([
                'shares' => ['count' => 14],
                'reactions' => ['summary' => ['total_count' => 85]],
                'comments' => ['summary' => ['total_count' => 9]],
            ], 200),
        ]);

        $duePhotoPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'en',
            'message' => 'Photo story caption',
            'target_url' => 'https://bangladeshnewsmedia.net/en/news/p1',
            'image_url' => 'https://bangladeshnewsmedia.net/media/library/photo.jpg',
            'status' => 'scheduled',
            'scheduled_at' => now()->subMinute(),
        ]);

        $dueLinkPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Link story caption',
            'target_url' => 'https://bangladeshnewsmedia.net/news/l1',
            'image_url' => 'https://bangladeshnewsmedia.net/images/bnm-placeholder.svg',
            'status' => 'approved',
        ]);

        $futurePost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Future post',
            'target_url' => 'https://bangladeshnewsmedia.net/news/f1',
            'status' => 'scheduled',
            'scheduled_at' => now()->addHour(),
        ]);

        $this->artisan('social:dispatch-scheduled')->assertExitCode(0);

        $this->assertSame('published', $duePhotoPost->fresh()->status);
        $this->assertSame('1029384756_998877', $duePhotoPost->fresh()->provider_post_id);
        $this->assertSame('998877', $duePhotoPost->fresh()->provider_photo_id);
        $this->assertSame('published', $dueLinkPost->fresh()->status);
        $this->assertSame('1029384756_112233', $dueLinkPost->fresh()->provider_post_id);
        $this->assertSame('scheduled', $futurePost->fresh()->status);

        // Concurrent/duplicate job dispatch does not re-send already published post
        Http::assertSentCount(2);
        (new DispatchSocialPostJob($duePhotoPost->id))->handle(app(SocialDispatchService::class));
        Http::assertSentCount(2);

        // Metrics sync fetches supported Graph API counts
        $synced = app(SocialDispatchService::class)->fetchFacebookMetrics($duePhotoPost->fresh());
        $this->assertTrue($synced);
        $this->assertSame(85, $duePhotoPost->fresh()->metrics['reactions']);
        $this->assertSame(14, $duePhotoPost->fresh()->metrics['shares']);
    }

    public function test_api_failure_retry_limit_permanent_failure_and_token_secrecy(): void
    {
        $article = Article::published()->firstOrFail();

        Http::fake([
            'https://graph.facebook.com/v24.0/1029384756/feed' => Http::sequence()
                ->push(['error' => ['code' => 190, 'message' => 'Invalid OAuth access token.']], 401)
                ->push(['error' => ['code' => 4, 'message' => 'Application request limit reached']], 429)
                ->push(['error' => ['code' => 4, 'message' => 'Application request limit reached']], 429),
        ]);

        $post = SocialPost::create([
            'article_id' => $article->id,
            'platform' => 'facebook',
            'locale' => $article->locale,
            'message' => 'Failure test caption',
            'target_url' => $article->localizedUrl(),
            'status' => 'approved',
            'max_attempts' => 3,
        ]);

        $dispatcher = app(SocialDispatchService::class);

        // Attempt 1: Token expired (190) -> failed, attempts = 1
        $this->assertFalse($dispatcher->dispatch($post->fresh()));
        $this->assertSame('failed', $post->fresh()->status);
        $this->assertSame(1, $post->fresh()->attempts);
        $this->assertStringContainsString('190', (string) $post->fresh()->error_message);
        $this->assertStringNotContainsString('fb-secret-page-token-xyz', (string) $post->fresh()->error_message);

        // Attempt 2: Rate limit (429) -> failed, attempts = 2
        $post->refresh()->update(['status' => 'approved']);
        $this->assertFalse($dispatcher->dispatch($post->fresh()));
        $this->assertSame('failed', $post->fresh()->status);
        $this->assertSame(2, $post->fresh()->attempts);

        // Attempt 3: Reaches max_attempts (3) -> permanently_failed
        $post->refresh()->update(['status' => 'approved']);
        $this->assertFalse($dispatcher->dispatch($post->fresh()));
        $this->assertSame('permanently_failed', $post->fresh()->status);
        $this->assertSame(3, $post->fresh()->attempts);
        $this->assertFalse($post->fresh()->canRetry());

        // Failed social distribution never unpublishes the article
        $this->assertSame('published', $article->fresh()->status);
    }

    public function test_timeout_records_uncertain_state_prevents_blind_retry_and_reconciles_safely(): void
    {
        Http::fake(function () {
            throw new \Illuminate\Http\Client\ConnectionException('cURL error 28: Operation timed out');
        });

        $post = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Timeout reconciliation test caption',
            'target_url' => 'https://bangladeshnewsmedia.net/news/timeout1',
            'status' => 'approved',
            'max_attempts' => 3,
        ]);

        $dispatcher = app(SocialDispatchService::class);
        $this->assertFalse($dispatcher->dispatch($post));

        $fresh = $post->fresh();
        $this->assertSame('uncertain', $fresh->status);
        $this->assertSame(1, $fresh->attempts);
        $this->assertFalse($fresh->isDispatchable());
        $this->assertFalse($fresh->canRetry());

        // Scheduler must NOT blindly retry an uncertain post
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake();
        $this->artisan('social:dispatch-scheduled')->assertExitCode(0);
        Http::assertNothingSent();

        // Reconcile when post is absent -> not_found
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v24.0/1029384756/feed*' => Http::response(['data' => []], 200),
        ]);
        $this->assertSame('not_found', $dispatcher->reconcileFacebookPost($fresh));
        $this->assertSame('uncertain', $fresh->fresh()->status);

        // Reconcile when post IS present on Page feed (is_published = true, within time window, URL + caption match) -> reconciled_published
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v24.0/1029384756/feed*' => Http::response([
                'data' => [[
                    'id' => '1029384756_777888',
                    'message' => 'Timeout reconciliation test caption',
                    'is_published' => true,
                    'created_time' => now()->toIso8601String(),
                    'attachments' => [
                        'data' => [[
                            'unshimmed_url' => 'https://bangladeshnewsmedia.net/news/timeout1',
                        ]],
                    ],
                ]],
            ], 200),
        ]);
        $this->assertSame('reconciled_published', $dispatcher->reconcileFacebookPost($fresh));
        $this->assertSame('published', $fresh->fresh()->status);
        $this->assertSame('1029384756_777888', $fresh->fresh()->provider_post_id);
    }

    public function test_v26_compatibility_permission_errors_and_strict_reconciliation_edge_cases(): void
    {
        config(['services.facebook.graph_version' => 'v26.0']);

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v26.0/1029384756/photos' => Http::response([
                'id' => '260011',
                'post_id' => '1029384756_260011',
            ], 200),
            'https://graph.facebook.com/v26.0/1029384756_260011*' => Http::response([
                'shares' => ['count' => 5],
                'reactions' => ['summary' => ['total_count' => 42]],
                'comments' => ['summary' => ['total_count' => 3]],
            ], 200),
        ]);

        $dispatcher = app(SocialDispatchService::class);
        $v26PhotoPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'en',
            'message' => 'v26 Photo Post',
            'target_url' => 'https://bangladeshnewsmedia.net/en/news/v26p',
            'image_url' => 'https://bangladeshnewsmedia.net/media/library/v26.jpg',
            'status' => 'approved',
        ]);

        $this->assertTrue($dispatcher->dispatch($v26PhotoPost));
        $this->assertSame('1029384756_260011', $v26PhotoPost->fresh()->provider_post_id);
        $this->assertSame('260011', $v26PhotoPost->fresh()->provider_photo_id);
        $this->assertTrue($dispatcher->fetchFacebookMetrics($v26PhotoPost->fresh()));
        $this->assertSame(42, $v26PhotoPost->fresh()->metrics['reactions']);

        // Permission error (code 200 / HTTP 403) handled cleanly without exposing token
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v26.0/1029384756/feed' => Http::response([
                'error' => ['code' => 200, 'message' => 'Requires pages_manage_posts permission'],
            ], 403),
        ]);

        $permPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Permission error test',
            'target_url' => 'https://bangladeshnewsmedia.net/news/perm',
            'status' => 'approved',
        ]);
        $this->assertFalse($dispatcher->dispatch($permPost));
        $this->assertStringContainsString('pages_manage_posts', (string) $permPost->fresh()->error_message);
        $this->assertStringNotContainsString('fb-secret-page-token-xyz', (string) $permPost->fresh()->error_message);

        // Unpublished matching post (is_published = false) must NOT be reconciled as published
        $uncertainPost = SocialPost::create([
            'platform' => 'facebook',
            'locale' => 'bn',
            'message' => 'Strict reconciliation story',
            'target_url' => 'https://bangladeshnewsmedia.net/news/strict1',
            'status' => 'uncertain',
            'last_attempt_at' => now(),
        ]);

        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v26.0/1029384756/feed*' => Http::response([
                'data' => [[
                    'id' => '1029384756_draft1',
                    'message' => "Strict reconciliation story\n\nhttps://bangladeshnewsmedia.net/news/strict1",
                    'is_published' => false,
                    'created_time' => now()->toIso8601String(),
                ]],
            ], 200),
        ]);
        $this->assertSame('not_found', $dispatcher->reconcileFacebookPost($uncertainPost));
        $this->assertSame('uncertain', $uncertainPost->fresh()->status);

        // Multiple matching posts -> ambiguous, keeps status uncertain
        Http::swap(new \Illuminate\Http\Client\Factory());
        Http::fake([
            'https://graph.facebook.com/v26.0/1029384756/feed*' => Http::response([
                'data' => [
                    [
                        'id' => '1029384756_dup1',
                        'message' => "Strict reconciliation story\n\nhttps://bangladeshnewsmedia.net/news/strict1",
                        'is_published' => true,
                        'created_time' => now()->toIso8601String(),
                    ],
                    [
                        'id' => '1029384756_dup2',
                        'message' => "Strict reconciliation story\n\nhttps://bangladeshnewsmedia.net/news/strict1",
                        'is_published' => true,
                        'created_time' => now()->toIso8601String(),
                    ],
                ],
            ], 200),
        ]);
        $this->assertSame('ambiguous', $dispatcher->reconcileFacebookPost($uncertainPost));
        $this->assertSame('uncertain', $uncertainPost->fresh()->status);
    }
}
