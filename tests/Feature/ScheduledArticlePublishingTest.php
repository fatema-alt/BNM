<?php

namespace Tests\Feature;

use App\Filament\Resources\ArticleResource\Pages\CreateArticle;
use App\Jobs\DistributePublishedArticleJob;
use App\Models\AiNewsAuditLog;
use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use App\Services\Portal\ScheduledArticlePublisherService;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class ScheduledArticlePublishingTest extends TestCase
{
    use RefreshDatabase;

    protected Category $category;

    protected User $editor;

    protected User $reporter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->category = Category::firstOrFail();
        $this->editor = User::factory()->create(['role' => 'sub_editor']);
        $this->reporter = User::where('email', 'reporter@bangladeshnewsmedia.net')->firstOrFail();
    }

    public function test_a_to_h_scheduled_publishing_transitions_only_due_scheduled_articles_and_preserves_translations(): void
    {
        $groupUuid = (string) Str::uuid();
        $dueTime = now()->subMinutes(5);

        $dueBn = Article::create([
            'locale' => 'bn',
            'translation_group_id' => $groupUuid,
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Due Scheduled Bangla Story',
            'body' => '<p>Bangla scheduled body.</p>',
            'status' => 'scheduled',
            'published_at' => $dueTime,
            'article_type' => 'standard',
        ]);

        $dueEn = Article::create([
            'locale' => 'en',
            'translation_group_id' => $groupUuid,
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Due Scheduled English Story',
            'body' => '<p>English scheduled body.</p>',
            'status' => 'scheduled',
            'published_at' => $dueTime,
            'article_type' => 'standard',
        ]);

        $future = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Future Scheduled Story',
            'body' => '<p>Future body.</p>',
            'status' => 'scheduled',
            'published_at' => now()->addHours(2),
            'article_type' => 'standard',
        ]);

        $draft = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Draft Story',
            'body' => '<p>Draft body.</p>',
            'status' => 'draft',
            'published_at' => $dueTime,
            'article_type' => 'standard',
        ]);

        $inReview = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'In Review Story',
            'body' => '<p>Review body.</p>',
            'status' => 'in_review',
            'published_at' => $dueTime,
            'article_type' => 'standard',
        ]);

        $trashedScheduled = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Trashed Scheduled Story',
            'body' => '<p>Trashed body.</p>',
            'status' => 'scheduled',
            'published_at' => $dueTime,
            'article_type' => 'standard',
        ]);
        $trashedScheduled->delete();

        $alreadyPublished = Article::published()->firstOrFail();
        $originalPublishedAt = $alreadyPublished->published_at;

        $this->artisan('articles:publish-scheduled')
            ->assertExitCode(0);

        // B, F, G: Due BN & EN stories published, original scheduled timestamp preserved
        $this->assertSame('published', $dueBn->fresh()->status);
        $this->assertSame('published', $dueEn->fresh()->status);
        $this->assertSame($dueTime->format('Y-m-d H:i:s'), $dueBn->fresh()->published_at->format('Y-m-d H:i:s'));

        // H: Translation link intact
        $this->assertSame($dueEn->id, $dueBn->fresh()->linkedTranslation()?->id);
        $this->assertSame($dueBn->id, $dueEn->fresh()->linkedTranslation()?->id);

        // A, C, D, E: Non-due / draft / in_review / trashed / already published untouched
        $this->assertSame('scheduled', $future->fresh()->status);
        $this->assertSame('draft', $draft->fresh()->status);
        $this->assertSame('in_review', $inReview->fresh()->status);
        $this->assertSame('scheduled', Article::withTrashed()->findOrFail($trashedScheduled->id)->status);
        $this->assertSame($originalPublishedAt?->format('Y-m-d H:i:s'), $alreadyPublished->fresh()->published_at?->format('Y-m-d H:i:s'));

        // Portal, RSS, and Sitemap reflect newly published stories
        $this->get($dueBn->fresh()->localizedUrl())->assertOk()->assertSee('Due Scheduled Bangla Story');
        $this->get('/en/rss')->assertOk()->assertSee('Due Scheduled English Story');
        $this->get('/sitemap.xml')->assertOk()->assertSee($dueBn->fresh()->short_code);
    }

    public function test_i_unauthorized_reporter_cannot_schedule_articles(): void
    {
        Livewire::actingAs($this->reporter)
            ->test(CreateArticle::class)
            ->fillForm([
                'locale' => 'bn',
                'article_type' => 'standard',
                'title' => 'Reporter Unauthorized Schedule Attempt',
                'body' => '<p>Reporter body.</p>',
                'category_id' => $this->category->id,
                'status' => 'scheduled',
            ])
            ->call('create')
            ->assertForbidden();

        $this->assertDatabaseMissing('articles', [
            'title' => 'Reporter Unauthorized Schedule Attempt',
        ]);
    }

    public function test_j_k_l_idempotency_concurrency_audit_logging_and_single_distribution(): void
    {
        Queue::fake();
        AiNewsSetting::setValue('onesignal_enabled', '1');

        $due = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Idempotent Scheduled Story',
            'body' => '<p>Idempotent body.</p>',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
            'article_type' => 'standard',
        ]);

        $service = app(ScheduledArticlePublisherService::class);

        // First execution publishes and logs once
        $first = $service->publishSingle($due->id);
        $this->assertTrue($first);

        // J & K: Repeated / concurrent execution on same ID returns false and does not duplicate
        $second = $service->publishSingle($due->id);
        $this->assertFalse($second);

        $this->artisan('articles:publish-scheduled')->assertExitCode(0);

        // L: Exactly one audit log and one distribution job
        $this->assertSame(1, AiNewsAuditLog::where('action', 'article_scheduled_published')
            ->where('target_id', $due->id)
            ->count());

        Queue::assertPushed(DistributePublishedArticleJob::class, 1);
    }

    public function test_m_failed_processing_leaves_article_scheduled_and_can_be_retried_safely(): void
    {
        $due = Article::create([
            'locale' => 'bn',
            'category_id' => $this->category->id,
            'author_id' => $this->editor->id,
            'title' => 'Retryable Scheduled Story',
            'body' => '<p>Retryable body.</p>',
            'status' => 'scheduled',
            'published_at' => now()->subMinute(),
            'article_type' => 'standard',
        ]);

        $failingService = new class extends ScheduledArticlePublisherService
        {
            public function publishSingle(int $articleId, ?\Carbon\CarbonInterface $now = null): bool
            {
                throw new \RuntimeException('Simulated transient failure');
            }
        };

        $failedResult = $failingService->publishDueArticles();
        $this->assertSame(1, $failedResult['processed']);
        $this->assertSame(0, $failedResult['published']);
        $this->assertSame(1, $failedResult['failed']);
        $this->assertSame('scheduled', $due->fresh()->status);

        // Retry with normal service succeeds
        $retryResult = app(ScheduledArticlePublisherService::class)->publishDueArticles();
        $this->assertSame(1, $retryResult['published']);
        $this->assertSame(0, $retryResult['failed']);
        $this->assertSame('published', $due->fresh()->status);
    }
}
