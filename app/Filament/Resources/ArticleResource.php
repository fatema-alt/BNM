<?php

namespace App\Filament\Resources;

use App\Filament\Pages\PhotocardStudio;
use App\Filament\Resources\ArticleResource\Pages;
use App\Filament\Resources\ArticleResource\RelationManagers\RevisionsRelationManager;
use App\Models\Article;
use App\Models\Category;
use App\Models\MediaItem;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Str;

class ArticleResource extends Resource
{
    protected static ?string $model = Article::class;

    protected static ?string $navigationIcon = 'heroicon-o-newspaper';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?int $navigationSort = 1;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('create_article')
            || PermissionMatrix::userCan('edit_own_article')
            || PermissionMatrix::userCan('edit_all_articles')
            || PermissionMatrix::userCan('publish_article');
    }

    public static function canView(Model $record): bool
    {
        return static::canViewAny();
    }

    public static function canCreate(): bool
    {
        return PermissionMatrix::userCan('create_article');
    }

    public static function canEdit(Model $record): bool
    {
        if (PermissionMatrix::userCan('edit_all_articles')) {
            return true;
        }

        if (! PermissionMatrix::userCan('edit_own_article') || (int) $record->author_id !== (int) auth()->id()) {
            return false;
        }

        if (! PermissionMatrix::userCan('publish_article') && in_array($record->status, ['published', 'scheduled'], true)) {
            return false;
        }

        return true;
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canRestore(Model $record): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canRestoreAny(): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canForceDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canForceDeleteAny(): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Story Content')
                            ->schema([
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('locale')
                                            ->label('Edition / Language')
                                            ->options([
                                                'bn' => 'বাংলা (Bangla)',
                                                'en' => 'English',
                                            ])
                                            ->default('bn')
                                            ->required(),
                                        Forms\Components\Select::make('article_type')
                                            ->label('Format')
                                            ->options([
                                                'standard' => 'Standard Article',
                                                'video' => 'Video Report (16:9)',
                                                'reel' => 'Reel / Short Video (9:16)',
                                                'gallery' => 'Photo Gallery',
                                            ])
                                            ->default('standard')
                                            ->live()
                                            ->required(),
                                    ]),
                                Forms\Components\TextInput::make('kicker')
                                    ->label('Kicker / Shoulder (e.g., বিশেষ প্রতিবেদন)')
                                    ->maxLength(120),
                                Forms\Components\TextInput::make('title')
                                    ->label('Headline')
                                    ->required()
                                    ->maxLength(255)
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (?string $state, Forms\Set $set, Forms\Get $get) {
                                        if (blank($get('slug')) && filled($state)) {
                                            $slug = Str::slug($state);
                                            $set('slug', $slug !== '' ? $slug : 'news-' . Str::lower(Str::random(6)));
                                        }
                                    }),
                                Forms\Components\TextInput::make('subtitle')
                                    ->label('Subhead / Deck')
                                    ->maxLength(255),
                                Forms\Components\Textarea::make('excerpt')
                                    ->label('Summary / Excerpt')
                                    ->rows(3)
                                    ->maxLength(500),
                                Forms\Components\RichEditor::make('body')
                                    ->label('Article Body')
                                    ->required()
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('correction_note')
                                    ->label('Public Correction / Update Note (Optional)')
                                    ->helperText('Displayed publicly on the article when filled to maintain reader trust.')
                                    ->rows(2)
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Section::make('Media & Video')
                            ->schema([
                                Forms\Components\Select::make('media_item_id')
                                    ->label('Reuse from Media Library')
                                    ->options(fn () => MediaItem::query()->latest()->limit(100)->pluck('title', 'id'))
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (?int $state, Forms\Set $set) {
                                        if (! $state) {
                                            return;
                                        }
                                        $media = MediaItem::find($state);
                                        if (! $media) {
                                            return;
                                        }
                                        $set('featured_image', $media->file_path);
                                        $set('photo_credit_type', $media->credit_type);
                                        if (filled($media->alt_text)) {
                                            $set('image_alt', $media->alt_text);
                                        }
                                        if (filled($media->caption)) {
                                            $set('featured_image_caption', $media->caption);
                                        }
                                    }),
                                Forms\Components\FileUpload::make('featured_image')
                                    ->label('Or Upload New Photo')
                                    ->image()
                                    ->directory('articles')
                                    ->imageEditor(),
                                Forms\Components\Grid::make(2)
                                    ->schema([
                                        Forms\Components\Select::make('photo_credit_type')
                                            ->label('Photo / Image Credit')
                                            ->options(MediaItem::CREDIT_TYPES)
                                            ->default('BNM'),
                                        Forms\Components\TextInput::make('image_alt')
                                            ->label('Image Alt Text')
                                            ->maxLength(180),
                                    ]),
                                Forms\Components\TextInput::make('featured_image_caption')
                                    ->label('Photo Caption')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('video_url')
                                    ->label('YouTube / Facebook Video URL')
                                    ->url()
                                    ->visible(fn (Forms\Get $get): bool => in_array($get('article_type'), ['video', 'reel'], true)),
                            ]),
                        Forms\Components\Section::make('SEO & Schema.org')
                            ->collapsed()
                            ->schema([
                                Forms\Components\TextInput::make('seo_title')
                                    ->label('SEO Meta Title')
                                    ->maxLength(160),
                                Forms\Components\Textarea::make('meta_description')
                                    ->label('SEO Meta Description')
                                    ->rows(2)
                                    ->maxLength(320),
                                Forms\Components\TextInput::make('focus_keywords')
                                    ->label('Focus Keywords (comma-separated)')
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('canonical_url')
                                    ->label('Canonical URL (optional override)')
                                    ->url()
                                    ->maxLength(255),
                                Forms\Components\Toggle::make('include_news_schema')
                                    ->label('Include Schema.org NewsArticle & Google News Sitemap')
                                    ->default(true),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Publishing')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->options(fn (): array => PermissionMatrix::userCan('publish_article')
                                        ? [
                                            'draft' => 'Draft',
                                            'in_review' => 'In Review',
                                            'scheduled' => 'Scheduled',
                                            'published' => 'Published',
                                        ]
                                        : [
                                            'draft' => 'Draft',
                                            'in_review' => 'In Review',
                                        ])
                                    ->default('draft')
                                    ->required(),
                                Forms\Components\DateTimePicker::make('published_at')
                                    ->label('Publish At')
                                    ->default(now())
                                    ->required(fn (Forms\Get $get): bool => $get('status') === 'scheduled')
                                    ->visible(fn (): bool => PermissionMatrix::userCan('publish_article')),
                                Forms\Components\Toggle::make('is_breaking')
                                    ->label('Breaking News Ticker')
                                    ->visible(fn (): bool => PermissionMatrix::userCan('manage_breaking'))
                                    ->disabled(fn (): bool => ! PermissionMatrix::userCan('manage_breaking')),
                                Forms\Components\Toggle::make('is_featured')
                                    ->label('Featured Story')
                                    ->visible(fn (): bool => PermissionMatrix::userCan('publish_article')),
                            ]),
                        Forms\Components\Section::make('Classification & Bilingual Link')
                            ->schema([
                                Forms\Components\Select::make('category_id')
                                    ->label('Category')
                                    ->options(fn () => Category::query()->orderBy('sort_order')->get()->mapWithKeys(
                                        fn (Category $cat) => [$cat->id => "{$cat->name_bn} ({$cat->name_en})"]
                                    ))
                                    ->searchable()
                                    ->required(),
                                Forms\Components\Select::make('author_id')
                                    ->label('Reporter / Author')
                                    ->relationship('author', 'name')
                                    ->default(fn () => auth()->id())
                                    ->disabled(fn (): bool => ! PermissionMatrix::userCan('edit_all_articles'))
                                    ->dehydrated()
                                    ->searchable()
                                    ->required(),
                                Forms\Components\TextInput::make('dateline')
                                    ->label('Dateline (e.g., নারায়ণগঞ্জ)')
                                    ->maxLength(100),
                                Forms\Components\Select::make('tags')
                                    ->relationship('tags', 'name_bn')
                                    ->multiple()
                                    ->preload(),
                                Forms\Components\Select::make('topics')
                                    ->label('Topics / Series')
                                    ->relationship('topics', 'name_bn')
                                    ->multiple()
                                    ->preload(),
                                Forms\Components\TextInput::make('short_code')
                                    ->label('Short URL Code')
                                    ->helperText('Auto-generated if left blank (used for shareable short links).')
                                    ->maxLength(12),
                                Forms\Components\TextInput::make('translation_group_id')
                                    ->label('Translation Group UUID')
                                    ->helperText('Paste the same UUID on the Bangla and English versions to link them.'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('locale')
                    ->badge()
                    ->color(fn (string $state): string => $state === 'bn' ? 'success' : 'info')
                    ->formatStateUsing(fn (string $state): string => $state === 'bn' ? 'বাংলা' : 'EN'),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(55)
                    ->description(fn (Article $record): string => $record->kicker ?? ''),
                Tables\Columns\TextColumn::make('category.name_bn')
                    ->label('Category')
                    ->sortable(),
                Tables\Columns\TextColumn::make('article_type')
                    ->badge()
                    ->label('Type'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'published' => 'success',
                        'in_review' => 'warning',
                        'scheduled' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\IconColumn::make('is_breaking')
                    ->boolean()
                    ->label('Breaking'),
                Tables\Columns\TextColumn::make('views_count')
                    ->numeric()
                    ->sortable()
                    ->label('Views'),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Publish / Scheduled At')
                    ->dateTime('d M Y H:i')
                    ->description(fn (Article $record): ?string => $record->status === 'scheduled' && $record->published_at
                        ? ($record->published_at->isFuture()
                            ? 'Upcoming: ' . $record->published_at->diffForHumans()
                            : 'Due for publish')
                        : null)
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('locale')
                    ->options(['bn' => 'বাংলা', 'en' => 'English']),
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'draft' => 'Draft',
                        'in_review' => 'In Review',
                        'scheduled' => 'Scheduled',
                        'published' => 'Published',
                    ]),
                Tables\Filters\SelectFilter::make('category_id')
                    ->label('Category')
                    ->relationship('category', 'name_bn'),
                Tables\Filters\TernaryFilter::make('is_ai_generated')
                    ->label('AI Generated'),
                Tables\Filters\Filter::make('upcoming_scheduled')
                    ->label('Upcoming Scheduled')
                    ->query(fn (Builder $query): Builder => $query->where('status', 'scheduled')->where('published_at', '>', now())),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('photocard')
                    ->label('Photocard')
                    ->icon('heroicon-o-photo')
                    ->color('success')
                    ->url(fn (Article $record): string => PhotocardStudio::getUrl(['article' => $record->id])),
                Tables\Actions\Action::make('distribute')
                    ->label('Push / FB')
                    ->icon('heroicon-o-share')
                    ->color('info')
                    ->visible(fn (Article $record): bool => $record->status === 'published' && PermissionMatrix::userCan('publish_article'))
                    ->action(function (Article $record) {
                        abort_unless(PermissionMatrix::userCan('publish_article'), 403);
                        $pushed = app(\App\Services\Distribution\OneSignalService::class)->sendArticleNotification($record, force: true);
                        $shared = app(\App\Services\Distribution\FacebookAutoShareService::class)->shareArticle($record, force: true);

                        \Filament\Notifications\Notification::make()
                            ->title('Distribution triggered')
                            ->body('OneSignal: ' . ($pushed ? 'Sent' : 'Skipped/Not configured') . ' · Facebook: ' . ($shared ? 'Shared' : 'Skipped/Not configured'))
                            ->info()
                            ->send();
                    }),
                Tables\Actions\Action::make('view_live')
                    ->label('View')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Article $record): string => $record->localizedUrl())
                    ->openUrlInNewTab()
                    ->visible(fn (Article $record): bool => $record->status === 'published'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('unpublish')
                        ->label('Move to Draft (Unpublish)')
                        ->icon('heroicon-o-archive-box')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (): bool => PermissionMatrix::userCan('publish_article'))
                        ->action(function ($records) {
                            abort_unless(PermissionMatrix::userCan('publish_article'), 403);
                            $records->each(function (Article $record) {
                                abort_unless(static::canEdit($record), 403);
                                $record->update(['status' => 'draft']);
                            });
                        }),
                    Tables\Actions\DeleteBulkAction::make()
                        ->visible(fn (): bool => PermissionMatrix::userCan('delete_article')),
                    Tables\Actions\RestoreBulkAction::make()
                        ->visible(fn (): bool => PermissionMatrix::userCan('delete_article')),
                    Tables\Actions\ForceDeleteBulkAction::make()
                        ->visible(fn (): bool => PermissionMatrix::userCan('delete_article')),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RevisionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListArticles::route('/'),
            'create' => Pages\CreateArticle::route('/create'),
            'edit' => Pages\EditArticle::route('/{record}/edit'),
        ];
    }
}
