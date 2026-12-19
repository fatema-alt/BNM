<?php

namespace App\Models;

use App\Services\Portal\PortalCacheService;
use App\Support\AuditLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class Article extends Model
{
    use SoftDeletes;
    protected $fillable = [
        'short_code',
        'translation_group_id',
        'locale',
        'category_id',
        'author_id',
        'media_item_id',
        'kicker',
        'title',
        'subtitle',
        'seo_title',
        'meta_description',
        'focus_keywords',
        'canonical_url',
        'include_news_schema',
        'excerpt',
        'body',
        'correction_note',
        'corrected_at',
        'featured_image',
        'featured_image_caption',
        'image_alt',
        'photo_credit_type',
        'article_type',
        'video_url',
        'dateline',
        'source_attribution',
        'source_url',
        'status',
        'is_breaking',
        'is_featured',
        'is_ai_generated',
        'ai_image_metadata',
        'published_at',
        'views_count',
    ];

    protected function casts(): array
    {
        return [
            'is_breaking' => 'boolean',
            'is_featured' => 'boolean',
            'is_ai_generated' => 'boolean',
            'include_news_schema' => 'boolean',
            'ai_image_metadata' => 'array',
            'corrected_at' => 'datetime',
            'published_at' => 'datetime',
            'views_count' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Article $article) {
            if (blank($article->short_code)) {
                do {
                    $code = Str::lower(Str::random(8));
                } while (static::where('short_code', $code)->exists());

                $article->short_code = $code;
            }

            if ($article->status === 'published' && blank($article->published_at)) {
                $article->published_at = now();
            }
        });

        static::saved(function (Article $article) {
            PortalCacheService::invalidateArticleCaches($article);

            $shouldDistribute = $article->status === 'published'
                && ($article->wasRecentlyCreated || $article->wasChanged('status'));

            if (! $shouldDistribute) {
                return;
            }

            if (AiNewsSetting::getValue('onesignal_enabled', '0') === '1' || AiNewsSetting::getValue('fb_auto_share_enabled', '0') === '1') {
                \App\Jobs\DistributePublishedArticleJob::dispatch($article->id);
            }
        });

        static::deleted(function (Article $article) {
            PortalCacheService::invalidateArticleCaches($article);
        });

        static::restored(function (Article $article) {
            PortalCacheService::invalidateArticleCaches($article);
        });

        static::updating(function (Article $article) {
            if ($article->isDirty('correction_note') && filled($article->correction_note)) {
                $article->corrected_at = now();
            }

            if (Schema::hasTable('redirects') && $article->isDirty(['short_code', 'category_id']) && $article->getOriginal('short_code')) {
                $oldCategory = Category::find($article->getOriginal('category_id'));
                $newCategory = Category::find($article->category_id);
                if ($oldCategory && $newCategory) {
                    $prefix = $article->locale === 'en' ? '/en' : '';
                    $fromPath = $prefix . '/' . $oldCategory->slug . '/' . $article->getOriginal('short_code');
                    $toPath = $prefix . '/' . $newCategory->slug . '/' . $article->short_code;
                    if ($fromPath !== $toPath) {
                        RedirectRule::updateOrCreate(
                            ['from_path' => $fromPath],
                            ['to_url' => $toPath, 'status_code' => 301, 'is_active' => true]
                        );
                    }
                }
            }

            if (Schema::hasTable('article_revisions') && $article->isDirty(['title', 'subtitle', 'excerpt', 'body', 'correction_note'])) {
                ArticleRevision::create([
                    'article_id' => $article->id,
                    'user_id' => auth()->id(),
                    'title' => (string) $article->getOriginal('title'),
                    'subtitle' => $article->getOriginal('subtitle'),
                    'excerpt' => $article->getOriginal('excerpt'),
                    'body' => (string) $article->getOriginal('body'),
                    'correction_note' => $article->getOriginal('correction_note'),
                    'created_at' => now(),
                ]);
            }
        });

        static::created(fn (Article $article) => AuditLogger::log('article_created', self::class, $article->id, ['title' => $article->title]));
        static::updated(fn (Article $article) => AuditLogger::log('article_updated', self::class, $article->id, ['status' => $article->status]));
        static::deleted(fn (Article $article) => AuditLogger::log('article_trashed', self::class, $article->id, ['title' => $article->title]));
        static::restored(fn (Article $article) => AuditLogger::log('article_restored', self::class, $article->id, ['title' => $article->title]));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function mediaItem(): BelongsTo
    {
        return $this->belongsTo(MediaItem::class, 'media_item_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function homepageSlots(): HasMany
    {
        return $this->hasMany(HomepageSlot::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(ArticleRevision::class)->orderByDesc('created_at');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ArticleComment::class)->latest();
    }

    public function topics(): BelongsToMany
    {
        return $this->belongsToMany(Topic::class, 'article_topic');
    }

    public function viewStats(): HasMany
    {
        return $this->hasMany(ArticleViewStat::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')
            ->where(function (Builder $q) {
                $q->whereNull('published_at')->orWhere('published_at', '<=', now());
            });
    }

    public function scopeForLocale(Builder $query, string $locale): Builder
    {
        return $query->where('locale', $locale);
    }

    public function localizedUrl(): string
    {
        $categorySlug = $this->category?->slug ?? 'news';

        if ($this->locale === 'en') {
            return route('en.article.show', [
                'category' => $categorySlug,
                'shortCode' => $this->short_code,
            ]);
        }

        return route('bn.article.show', [
            'category' => $categorySlug,
            'shortCode' => $this->short_code,
        ]);
    }

    public function linkedTranslation(): ?self
    {
        if (blank($this->translation_group_id)) {
            return null;
        }

        $targetLocale = $this->locale === 'bn' ? 'en' : 'bn';

        return static::published()
            ->where('translation_group_id', $this->translation_group_id)
            ->where('locale', $targetLocale)
            ->first();
    }

    public function imageUrl(?string $size = null): string
    {
        if ($this->mediaItem) {
            return $this->mediaItem->url($size);
        }

        if (blank($this->featured_image)) {
            return asset('images/bnm-placeholder.svg');
        }

        if (Str::startsWith($this->featured_image, ['http://', 'https://', '/'])) {
            return $this->featured_image;
        }

        return url('/media/' . ltrim($this->featured_image, '/'));
    }

    public function imageSrcset(): ?string
    {
        return $this->mediaItem?->srcset();
    }

    public function photoCreditLine(string $locale = 'bn'): string
    {
        if ($this->mediaItem) {
            return $this->mediaItem->formattedCredit($locale);
        }

        $type = $this->photo_credit_type ?: ($this->is_ai_generated ? 'Illustration' : 'BNM');

        return match ($type) {
            'Illustration' => $locale === 'bn' ? 'অলংকরণ: এআই নিউজরুম' : 'Illustration: AI Newsroom',
            'Agency' => $locale === 'bn' ? 'ছবি: এজেন্সি' : 'Photo: Agency',
            default => $locale === 'bn' ? 'ছবি: বিএনএম' : 'Photo: BNM',
        };
    }

    public function embedVideoUrl(): ?string
    {
        if (blank($this->video_url)) {
            return null;
        }

        $url = trim($this->video_url);

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $matches)) {
            return 'https://www.youtube.com/embed/' . $matches[1];
        }

        if (Str::contains($url, 'facebook.com')) {
            return 'https://www.facebook.com/plugins/video.php?href=' . urlencode($url) . '&show_text=false';
        }

        return $url;
    }
}
