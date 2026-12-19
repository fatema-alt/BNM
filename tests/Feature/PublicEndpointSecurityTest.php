<?php

namespace Tests\Feature;

use App\Models\AiNewsSetting;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\Category;
use App\Models\NewsletterSubscriber;
use App\Models\Poll;
use App\Models\PollVote;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class PublicEndpointSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected Article $publishedArticle;

    protected Article $draftArticle;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->publishedArticle = Article::published()->firstOrFail();
        $this->draftArticle = Article::create([
            'locale' => 'bn',
            'category_id' => Category::firstOrFail()->id,
            'author_id' => $this->publishedArticle->author_id,
            'title' => 'Draft Article Not Commentable',
            'body' => '<p>Draft body.</p>',
            'status' => 'draft',
            'article_type' => 'standard',
        ]);

        AiNewsSetting::setValue('comments_enabled', '1');
    }

    public function test_a_b_c_e_comments_validation_sanitization_draft_block_and_deduplication(): void
    {
        // A. Valid comment accepted as pending with HTML stripped
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => '<b>Reader Name</b>',
                'author_email' => 'Reader@Example.COM',
                'body' => '<script>alert(1)</script>Great reporting on local transit!',
                'locale' => 'en',
            ])
            ->assertRedirect()
            ->assertSessionHas('comment_success');

        $comment = ArticleComment::where('article_id', $this->publishedArticle->id)->latest('id')->firstOrFail();
        $this->assertSame('pending', $comment->status);
        $this->assertSame('Reader Name', $comment->author_name);
        $this->assertSame('reader@example.com', $comment->author_email);
        $this->assertSame('alert(1)Great reporting on local transit!', $comment->body);

        // E. Repeated identical comment within 5 minutes does not create duplicate row
        $countBefore = ArticleComment::count();
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => 'Reader Name',
                'body' => 'alert(1)Great reporting on local transit!',
                'locale' => 'en',
            ])
            ->assertRedirect();
        $this->assertSame($countBefore, ArticleComment::count());

        // B. Invalid comments rejected (script-only body, draft article)
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.11'])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => 'Reader',
                'body' => '<script></script>',
            ])
            ->assertSessionHasErrors('body');

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.12'])
            ->post('/comments', [
                'article_id' => $this->draftArticle->id,
                'author_name' => 'Reader',
                'body' => 'Commenting on unpublished draft.',
            ])
            ->assertSessionHasErrors('article_id');

        // C. Oversized comment (>1000 chars) rejected
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.13'])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => 'Reader',
                'body' => str_repeat('a', 1005),
            ])
            ->assertSessionHasErrors('body');
    }

    public function test_d_comment_rate_limiting_returns_429(): void
    {
        $ip = '198.51.100.20';
        RateLimiter::clear('comments|ip:' . $ip);

        for ($i = 1; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/comments', [
                    'article_id' => $this->publishedArticle->id,
                    'author_name' => 'Reader ' . $i,
                    'body' => 'Unique comment number ' . $i,
                ])
                ->assertRedirect();
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => 'Reader 6',
                'body' => 'Unique comment number 6',
            ])
            ->assertStatus(429);
    }

    public function test_f_g_h_i_newsletter_validation_normalization_duplicates_and_rate_limit(): void
    {
        $ip = '198.51.100.30';

        // F. Valid email normalized and stored
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/newsletter/subscribe', [
                'email' => '  Subscriber@Example.COM ',
                'locale' => 'en',
            ])
            ->assertRedirect()
            ->assertSessionHas('newsletter_success');

        $this->assertDatabaseHas('newsletter_subscribers', [
            'email' => 'subscriber@example.com',
            'status' => 'pending',
        ]);

        // H. Duplicate subscription returns same generic success without duplicate row
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/newsletter/subscribe', [
                'email' => 'subscriber@example.com',
                'locale' => 'en',
            ])
            ->assertRedirect()
            ->assertSessionHas('newsletter_success');
        $this->assertSame(1, NewsletterSubscriber::where('email', 'subscriber@example.com')->count());

        // G. Invalid email rejected
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/newsletter/subscribe', [
                'email' => 'not-an-email',
            ])
            ->assertSessionHasErrors('email');

        // I. Rate limit (5/min) triggers 429 on 6th attempt
        for ($i = 4; $i <= 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/newsletter/subscribe', ['email' => "user{$i}@example.com"]);
        }

        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/newsletter/subscribe', ['email' => 'user6@example.com'])
            ->assertStatus(429);
    }

    public function test_j_k_l_m_n_o_p_poll_voting_security_and_concurrency_protection(): void
    {
        $activePoll = Poll::create(['locale' => 'bn', 'question' => 'Active Poll?', 'is_active' => true]);
        $optA = $activePoll->options()->create(['label' => 'Yes', 'sort_order' => 1]);
        $activePoll->options()->create(['label' => 'No', 'sort_order' => 2]);

        $inactivePoll = Poll::create(['locale' => 'bn', 'question' => 'Inactive Poll?', 'is_active' => false]);
        $inactiveOpt = $inactivePoll->options()->create(['label' => 'Opt', 'sort_order' => 1]);

        $expiredPoll = Poll::create(['locale' => 'bn', 'question' => 'Expired Poll?', 'is_active' => true, 'ends_at' => now()->subMinute()]);
        $expiredOpt = $expiredPoll->options()->create(['label' => 'Opt', 'sort_order' => 1]);

        $otherPoll = Poll::create(['locale' => 'bn', 'question' => 'Other Poll?', 'is_active' => true]);
        $otherOpt = $otherPoll->options()->create(['label' => 'Other', 'sort_order' => 1]);

        // J. Inactive poll rejected
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.40'])
            ->post("/polls/{$inactivePoll->id}/vote", ['poll_option_id' => $inactiveOpt->id])
            ->assertForbidden();

        // K. Expired poll rejected
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.40'])
            ->post("/polls/{$expiredPoll->id}/vote", ['poll_option_id' => $expiredOpt->id])
            ->assertForbidden();

        // L & M. Invalid option ID and option belonging to another poll rejected
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.41'])
            ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => 999999])
            ->assertSessionHasErrors('poll_option_id');

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.41'])
            ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => $otherOpt->id])
            ->assertSessionHasErrors('poll_option_id');

        // N. Valid vote succeeds, duplicate vote rejected
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => $optA->id])
            ->assertRedirect()
            ->assertSessionHas('poll_success');
        $this->assertSame(1, $optA->fresh()->votes_count);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.42'])
            ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => $optA->id])
            ->assertRedirect()
            ->assertSessionHasErrors('poll_option_id');
        $this->assertSame(1, $optA->fresh()->votes_count);
        $this->assertSame(1, PollVote::where('poll_id', $activePoll->id)->count());

        // O. Database unique constraint prevents concurrent duplicate votes
        $this->expectException(\Illuminate\Database\QueryException::class);
        try {
            PollVote::create([
                'poll_id' => $activePoll->id,
                'poll_option_id' => $optA->id,
                'ip_hash' => hash('sha256', '198.51.100.42|' . $activePoll->id),
            ]);
        } finally {
            // P. Rate limiting (10/min) triggers 429 on 11th request
            $rateIp = '198.51.100.43';
            for ($i = 1; $i <= 10; $i++) {
                $this->withServerVariables(['REMOTE_ADDR' => $rateIp])
                    ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => $optA->id]);
            }
            $this->withServerVariables(['REMOTE_ADDR' => $rateIp])
                ->post("/polls/{$activePoll->id}/vote", ['poll_option_id' => $optA->id])
                ->assertStatus(429);
        }
    }

    public function test_q_honeypot_submissions_are_dropped_without_creating_records(): void
    {
        $commentsBefore = ArticleComment::count();
        $subscribersBefore = NewsletterSubscriber::count();
        $poll = Poll::create(['locale' => 'bn', 'question' => 'HP Poll?', 'is_active' => true]);
        $opt = $poll->options()->create(['label' => 'Yes', 'sort_order' => 1]);

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
            ->post('/comments', [
                'article_id' => $this->publishedArticle->id,
                'author_name' => 'Bot',
                'body' => 'Spam comment',
                'website_hp' => 'http://spam.example.com',
            ])
            ->assertRedirect();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
            ->post('/newsletter/subscribe', [
                'email' => 'bot@spam.example.com',
                'website_hp' => '1',
            ])
            ->assertRedirect();

        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.50'])
            ->post("/polls/{$poll->id}/vote", [
                'poll_option_id' => $opt->id,
                'website_hp' => 'bot',
            ])
            ->assertRedirect();

        $this->assertSame($commentsBefore, ArticleComment::count());
        $this->assertSame($subscribersBefore, NewsletterSubscriber::count());
        $this->assertSame(0, PollVote::where('poll_id', $poll->id)->count());
    }
}
