<?php

namespace Tests\Feature;

use App\Filament\Pages\Dashboard;
use App\Filament\Resources\ArticleResource\Pages\CreateArticle;
use App\Filament\Resources\ArticleResource\Pages\EditArticle;
use App\Filament\Resources\ArticleResource\Pages\ListArticles;
use App\Models\AiNewsProviderConfig;
use App\Models\AiNewsSource;
use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\NewsPortalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RbacSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $chiefEditor;

    protected User $subEditor;

    protected User $reporter;

    protected User $otherReporter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(NewsPortalSeeder::class);

        $this->superAdmin = User::where('email', 'admin@bangladeshnewsmedia.net')->firstOrFail();
        $this->chiefEditor = User::factory()->create(['role' => 'chief_editor']);
        $this->subEditor = User::factory()->create(['role' => 'sub_editor']);
        $this->reporter = User::where('email', 'reporter@bangladeshnewsmedia.net')->firstOrFail();
        $this->otherReporter = User::factory()->create(['role' => 'reporter']);
    }

    public function test_unauthorized_admin_resources_and_direct_urls_return_403_for_reporter(): void
    {
        $restrictedForReporter = [
            '/admin/users',
            '/admin/role-permissions-matrix',
            '/admin/audit-logs',
            '/admin/breaking-tickers',
            '/admin/article-comments',
            '/admin/video-reels',
            '/admin/polls',
            '/admin/live-blogs',
            '/admin/topics',
            '/admin/ai-newsroom-dashboard',
            '/admin/ai-news-sources',
            '/admin/ai-news-exception-queue',
            '/admin/ai-news-generation-logs',
            '/admin/ai-news-provider-configs',
            '/admin/ai-news-automation-rules',
            '/admin/homepage-slots',
            '/admin/ad-placements',
            '/admin/analytics-dashboard',
            '/admin/site-settings',
            '/admin/site-seo-settings',
            '/admin/distribution-settings',
            '/admin/newsletter-subscribers',
            '/admin/social-posts',
            '/admin/redirect-rules',
            '/admin/not-found-logs',
            '/admin/static-pages',
            '/admin/categories',
            '/admin/tags',
        ];

        foreach ($restrictedForReporter as $url) {
            $this->actingAs($this->reporter)
                ->get($url)
                ->assertForbidden();
        }
    }

    public function test_sub_editor_cannot_access_ai_ads_site_settings_or_user_management(): void
    {
        $restrictedForSubEditor = [
            '/admin/users',
            '/admin/role-permissions-matrix',
            '/admin/audit-logs',
            '/admin/ai-newsroom-dashboard',
            '/admin/ai-news-sources',
            '/admin/ai-news-exception-queue',
            '/admin/ai-news-generation-logs',
            '/admin/ai-news-provider-configs',
            '/admin/ai-news-automation-rules',
            '/admin/homepage-slots',
            '/admin/ad-placements',
            '/admin/analytics-dashboard',
            '/admin/site-settings',
            '/admin/site-seo-settings',
            '/admin/distribution-settings',
            '/admin/newsletter-subscribers',
            '/admin/social-posts',
            '/admin/redirect-rules',
            '/admin/not-found-logs',
            '/admin/static-pages',
            '/admin/categories',
            '/admin/tags',
        ];

        foreach ($restrictedForSubEditor as $url) {
            $this->actingAs($this->subEditor)
                ->get($url)
                ->assertForbidden();
        }

        // Sub-editor CAN access permitted editorial modules
        foreach ([
            '/admin/articles',
            '/admin/breaking-tickers',
            '/admin/article-comments',
            '/admin/video-reels',
            '/admin/polls',
            '/admin/live-blogs',
            '/admin/topics',
            '/admin/photocard-studio',
        ] as $allowedUrl) {
            $this->actingAs($this->subEditor)
                ->get($allowedUrl)
                ->assertOk();
        }
    }

    public function test_chief_editor_cannot_access_super_admin_only_settings_or_modify_super_admin(): void
    {
        foreach ([
            '/admin/site-settings',
            '/admin/site-seo-settings',
            '/admin/distribution-settings',
            '/admin/static-pages',
            '/admin/categories',
            '/admin/tags',
        ] as $url) {
            $this->actingAs($this->chiefEditor)
                ->get($url)
                ->assertForbidden();
        }

        // Chief editor cannot edit super_admin user record
        $this->actingAs($this->chiefEditor);
        $this->assertFalse(\App\Filament\Resources\UserResource::canEdit($this->superAdmin));
        $this->assertFalse(\App\Filament\Resources\UserResource::canDelete($this->superAdmin));
    }

    public function test_super_admin_retains_access_to_all_admin_pages(): void
    {
        foreach ([
            '/admin',
            '/admin/articles',
            '/admin/media-items',
            '/admin/photocard-studio',
            '/admin/users',
            '/admin/role-permissions-matrix',
            '/admin/audit-logs',
            '/admin/breaking-tickers',
            '/admin/article-comments',
            '/admin/video-reels',
            '/admin/polls',
            '/admin/live-blogs',
            '/admin/topics',
            '/admin/ai-newsroom-dashboard',
            '/admin/ai-news-sources',
            '/admin/ai-news-exception-queue',
            '/admin/ai-news-generation-logs',
            '/admin/ai-news-provider-configs',
            '/admin/ai-news-automation-rules',
            '/admin/homepage-slots',
            '/admin/ad-placements',
            '/admin/analytics-dashboard',
            '/admin/site-settings',
            '/admin/site-seo-settings',
            '/admin/distribution-settings',
            '/admin/newsletter-subscribers',
            '/admin/social-posts',
            '/admin/redirect-rules',
            '/admin/not-found-logs',
            '/admin/static-pages',
            '/admin/categories',
            '/admin/tags',
        ] as $url) {
            $this->actingAs($this->superAdmin)
                ->get($url)
                ->assertOk();
        }
    }

    public function test_reporter_cannot_publish_or_activate_breaking_news_even_via_tampered_livewire_state(): void
    {
        $category = Category::firstOrFail();

        Livewire::actingAs($this->reporter)
            ->test(CreateArticle::class)
            ->fillForm([
                'locale' => 'bn',
                'article_type' => 'standard',
                'title' => 'Reporter Tampered Publish Attempt',
                'body' => '<p>Reporter story body content for testing.</p>',
                'category_id' => $category->id,
                'status' => 'published',
            ])
            ->call('create')
            ->assertForbidden();

        $this->assertDatabaseMissing('articles', [
            'title' => 'Reporter Tampered Publish Attempt',
        ]);

        // Reporter CAN create a draft or in_review article
        Livewire::actingAs($this->reporter)
            ->test(CreateArticle::class)
            ->fillForm([
                'locale' => 'bn',
                'article_type' => 'standard',
                'title' => 'Reporter Valid Draft Story',
                'body' => '<p>Valid reporter draft body.</p>',
                'category_id' => $category->id,
                'status' => 'in_review',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $created = Article::where('title', 'Reporter Valid Draft Story')->firstOrFail();
        $this->assertSame('in_review', $created->status);
        $this->assertSame($this->reporter->id, $created->author_id);
        $this->assertFalse($created->is_breaking);

        // Tampering with hidden/disabled is_breaking on edit cannot activate breaking news
        Livewire::actingAs($this->reporter)
            ->test(EditArticle::class, ['record' => $created->getRouteKey()])
            ->set('data.is_breaking', true)
            ->call('save');

        $this->assertFalse($created->fresh()->is_breaking);
    }

    public function test_reporter_cannot_edit_other_users_articles_or_delete_any_article(): void
    {
        $category = Category::firstOrFail();
        $otherArticle = Article::create([
            'locale' => 'bn',
            'category_id' => $category->id,
            'author_id' => $this->otherReporter->id,
            'title' => 'Other Reporter Story',
            'body' => '<p>Other reporter content.</p>',
            'status' => 'draft',
            'article_type' => 'standard',
        ]);

        $this->actingAs($this->reporter)
            ->get("/admin/articles/{$otherArticle->id}/edit")
            ->assertForbidden();

        $ownArticle = Article::create([
            'locale' => 'bn',
            'category_id' => $category->id,
            'author_id' => $this->reporter->id,
            'title' => 'Own Reporter Story',
            'body' => '<p>Own reporter content.</p>',
            'status' => 'draft',
            'article_type' => 'standard',
        ]);

        $this->actingAs($this->reporter)
            ->get("/admin/articles/{$ownArticle->id}/edit")
            ->assertOk();

        $this->actingAs($this->reporter);
        $this->assertFalse(\App\Filament\Resources\ArticleResource::canDelete($ownArticle));
        $this->assertFalse(\App\Filament\Resources\ArticleResource::canDeleteAny());
    }

    public function test_custom_and_bulk_actions_enforce_permissions(): void
    {
        $category = Category::firstOrFail();
        $publishedArticle = Article::create([
            'locale' => 'bn',
            'category_id' => $category->id,
            'author_id' => $this->reporter->id,
            'title' => 'Published Article For Action Test',
            'body' => '<p>Published body content.</p>',
            'status' => 'published',
            'published_at' => now(),
            'article_type' => 'standard',
        ]);

        // Reporter cannot trigger bulk unpublish or distribute custom action
        Livewire::actingAs($this->reporter)
            ->test(ListArticles::class)
            ->assertTableActionHidden('distribute', $publishedArticle)
            ->assertTableBulkActionHidden('unpublish')
            ->assertTableBulkActionHidden('delete');

        // Sub-editor CAN see distribute and unpublish, but NOT bulk delete
        Livewire::actingAs($this->subEditor)
            ->test(ListArticles::class)
            ->assertTableActionVisible('distribute', $publishedArticle)
            ->assertTableBulkActionVisible('unpublish')
            ->assertTableBulkActionHidden('delete');

        // Reporter cannot trigger Dashboard::scanSourcesNow()
        Livewire::actingAs($this->reporter)
            ->test(Dashboard::class)
            ->call('scanSourcesNow')
            ->assertForbidden();
    }

    public function test_ai_provider_and_source_api_keys_are_not_hydrated_into_edit_responses(): void
    {
        $provider = AiNewsProviderConfig::create([
            'name' => 'Secret OpenAI',
            'capability' => 'text',
            'provider' => 'openai',
            'api_key' => 'sk-super-secret-test-key-99999',
            'model' => 'gpt-4o-mini',
            'is_active' => true,
        ]);

        $source = AiNewsSource::create([
            'name' => 'Secret API Source',
            'source_type' => 'news_api',
            'website_url' => 'https://example.com',
            'api_endpoint' => 'https://example.com/api',
            'api_key' => 'src-super-secret-token-88888',
            'permission_status' => 'licensed',
            'is_enabled' => true,
        ]);

        $providerResponse = $this->actingAs($this->superAdmin)->get('/admin/ai-news-provider-configs');
        $providerResponse->assertOk();
        $providerResponse->assertDontSee('sk-super-secret-test-key-99999');

        $sourceResponse = $this->actingAs($this->superAdmin)->get('/admin/ai-news-sources');
        $sourceResponse->assertOk();
        $sourceResponse->assertDontSee('src-super-secret-token-88888');
    }

    public function test_chief_editor_cannot_escalate_permissions_or_roles_and_last_super_admin_is_protected(): void
    {
        // Chief editor cannot grant reporter sensitive permissions or modify chief_editor row
        Livewire::actingAs($this->chiefEditor)
            ->test(\App\Filament\Pages\RolePermissionsMatrix::class)
            ->set('matrix.reporter.manage_ai', true)
            ->call('save')
            ->assertForbidden();

        $this->assertFalse(\App\Support\PermissionMatrix::userCan('manage_ai', $this->reporter));

        // Chief editor cannot change their own role
        $this->actingAs($this->chiefEditor);
        try {
            $this->chiefEditor->update(['role' => 'super_admin']);
            $this->fail('Expected 403 when chief_editor tries to change own role.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertSame('chief_editor', $this->chiefEditor->fresh()->role);
        $this->actingAs($this->chiefEditor->fresh());

        // Chief editor cannot create a super_admin or chief_editor user
        try {
            User::create([
                'name' => 'Rogue Admin',
                'email' => 'rogue@bangladeshnewsmedia.net',
                'password' => 'password123',
                'role' => 'super_admin',
            ]);
            $this->fail('Expected 403 when chief_editor creates super_admin.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }
        $this->assertDatabaseMissing('users', ['email' => 'rogue@bangladeshnewsmedia.net']);

        // Last super_admin cannot be deleted or demoted
        $this->actingAs($this->superAdmin);
        $this->assertSame(1, User::where('role', 'super_admin')->count());
        $this->assertFalse(\App\Filament\Resources\UserResource::canDelete($this->superAdmin));

        try {
            $this->superAdmin->update(['role' => 'reporter']);
            $this->fail('Expected 422 when demoting last super_admin.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(422, $e->getStatusCode());
        }
        $this->assertSame('super_admin', $this->superAdmin->fresh()->role);
    }

    public function test_reporter_cannot_edit_or_restore_revisions_on_published_or_scheduled_own_articles(): void
    {
        $category = Category::firstOrFail();

        $publishedOwn = Article::create([
            'locale' => 'bn',
            'category_id' => $category->id,
            'author_id' => $this->reporter->id,
            'title' => 'Published Story By Reporter',
            'body' => '<p>Published body.</p>',
            'status' => 'published',
            'published_at' => now(),
            'article_type' => 'standard',
        ]);

        $scheduledOwn = Article::create([
            'locale' => 'bn',
            'category_id' => $category->id,
            'author_id' => $this->reporter->id,
            'title' => 'Scheduled Story By Reporter',
            'body' => '<p>Scheduled body.</p>',
            'status' => 'scheduled',
            'published_at' => now()->addHour(),
            'article_type' => 'standard',
        ]);

        // Reporter cannot edit or view revisions on their published or scheduled articles
        $this->actingAs($this->reporter)
            ->get("/admin/articles/{$publishedOwn->id}/edit")
            ->assertForbidden();

        $this->actingAs($this->reporter)
            ->get("/admin/articles/{$scheduledOwn->id}/edit")
            ->assertForbidden();

        $this->actingAs($this->reporter);
        $this->assertFalse(\App\Filament\Resources\ArticleResource\RelationManagers\RevisionsRelationManager::canViewForRecord($publishedOwn, EditArticle::class));
        $this->assertFalse(\App\Filament\Resources\ArticleResource\RelationManagers\RevisionsRelationManager::canViewForRecord($scheduledOwn, EditArticle::class));

        // Sub-editor CAN edit and view revisions on the published article
        Livewire::actingAs($this->subEditor)
            ->test(EditArticle::class, ['record' => $publishedOwn->getRouteKey()])
            ->assertOk();
        $this->assertTrue(\App\Filament\Resources\ArticleResource\RelationManagers\RevisionsRelationManager::canViewForRecord($publishedOwn, EditArticle::class));
    }

    public function test_media_item_record_level_authorization_and_distribution_secret_preservation(): void
    {
        $ownMedia = \App\Models\MediaItem::create([
            'title' => 'Reporter Photo',
            'file_path' => 'library/reporter.jpg',
            'uploaded_by' => $this->reporter->id,
        ]);
        $otherMedia = \App\Models\MediaItem::create([
            'title' => 'Other Photo',
            'file_path' => 'library/other.jpg',
            'uploaded_by' => $this->otherReporter->id,
        ]);

        $this->actingAs($this->reporter);
        $this->assertTrue(\App\Filament\Resources\MediaItemResource::canEdit($ownMedia));
        $this->assertFalse(\App\Filament\Resources\MediaItemResource::canEdit($otherMedia));
        $this->assertFalse(\App\Filament\Resources\MediaItemResource::canDelete($ownMedia));

        // DistributionSettings preserves existing encrypted secrets when saved with empty secret inputs
        \App\Models\AiNewsSetting::setEncrypted('onesignal_rest_api_key', 'os-secret-token-123');
        \App\Models\AiNewsSetting::setEncrypted('fb_page_access_token', 'fb-secret-token-456');

        Livewire::actingAs($this->superAdmin)
            ->test(\App\Filament\Pages\DistributionSettings::class)
            ->assertDontSee('os-secret-token-123')
            ->assertDontSee('fb-secret-token-456')
            ->set('onesignalEnabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('os-secret-token-123', \App\Models\AiNewsSetting::getEncrypted('onesignal_rest_api_key'));
        $this->assertSame('fb-secret-token-456', \App\Models\AiNewsSetting::getEncrypted('fb_page_access_token'));
    }
}
