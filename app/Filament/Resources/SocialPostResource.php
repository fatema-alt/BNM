<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SocialPostResource\Pages;
use App\Models\Article;
use App\Models\SocialPost;
use App\Services\Portal\SocialCaptionGeneratorService;
use App\Services\Portal\SocialDispatchService;
use App\Support\AuditLogger;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class SocialPostResource extends Resource
{
    protected static ?string $model = SocialPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Social Scheduler';

    protected static ?int $navigationSort = 7;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canView(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canCreate(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canEdit(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('manage_ads');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('platform')
                ->options([
                    'facebook' => 'Facebook',
                    'youtube' => 'YouTube',
                    'instagram' => 'Instagram',
                    'x' => 'X (Twitter)',
                    'telegram' => 'Telegram',
                    'whatsapp' => 'WhatsApp Channel',
                ])
                ->required()
                ->live(),
            Forms\Components\Select::make('article_id')
                ->label('Article (optional — auto-fills template)')
                ->relationship('article', 'title')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function ($state, Forms\Get $get, Forms\Set $set) {
                    if (! $state) {
                        return;
                    }
                    $article = Article::with('category')->find($state);
                    if (! $article) {
                        return;
                    }
                    $platform = $get('platform') ?: 'facebook';
                    $set('target_url', $article->localizedUrl());
                    $set('message', app(SocialDispatchService::class)->renderTemplate($platform, $article));
                }),
            Forms\Components\TextInput::make('target_url')->url()->columnSpanFull(),
            Forms\Components\TextInput::make('image_url')->label('Featured / Photocard Image URL')->url()->columnSpanFull(),
            Forms\Components\Textarea::make('message')->rows(4)->required()->columnSpanFull(),
            Forms\Components\Select::make('status')
                ->options(SocialPost::STATUSES)
                ->default('pending_approval')
                ->required(),
            Forms\Components\DateTimePicker::make('scheduled_at')->label('Schedule At'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('platform')->badge(),
                Tables\Columns\TextColumn::make('locale')->badge()->label('Lang'),
                Tables\Columns\TextColumn::make('message')->limit(50)->searchable(),
                Tables\Columns\TextColumn::make('caption_source')->badge()->label('Source'),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'published' => 'success',
                    'approved', 'scheduled', 'publishing' => 'info',
                    'failed', 'permanently_failed' => 'danger',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('attempts')->label('Tries')->formatStateUsing(fn (SocialPost $record): string => "{$record->attempts}/{$record->max_attempts}"),
                Tables\Columns\TextColumn::make('provider_post_id')->label('FB Post ID')->limit(18)->placeholder('—'),
                Tables\Columns\TextColumn::make('provider_photo_id')->label('FB Photo ID')->limit(18)->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('error_message')->label('Error')->limit(30)->placeholder('—'),
                Tables\Columns\TextColumn::make('scheduled_at')->since()->placeholder('—'),
                Tables\Columns\TextColumn::make('published_at')->since()->placeholder('—'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(SocialPost::STATUSES),
                Tables\Filters\SelectFilter::make('platform')->options([
                    'facebook' => 'Facebook',
                    'telegram' => 'Telegram',
                    'whatsapp' => 'WhatsApp',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('generate_ai_caption')
                    ->label('AI Caption')
                    ->icon('heroicon-o-sparkles')
                    ->color('info')
                    ->visible(fn (SocialPost $record): bool => $record->article !== null && in_array($record->status, ['draft', 'pending_approval'], true) && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $generated = app(SocialCaptionGeneratorService::class)->generate($record->article);
                        $record->update([
                            'message' => $generated['caption'],
                            'caption_source' => $generated['is_ai_generated'] ? 'ai' : 'template',
                            'is_ai_generated' => $generated['is_ai_generated'],
                        ]);
                        Notification::make()->title('Caption generated')->success()->send();
                    }),
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (SocialPost $record): bool => in_array($record->status, ['draft', 'pending_approval'], true) && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $record->update([
                            'status' => $record->scheduled_at ? 'scheduled' : 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        AuditLogger::log('social_post_approved', SocialPost::class, $record->id);
                        Notification::make()->title('Social post approved')->success()->send();
                    }),
                Tables\Actions\Action::make('dispatch_now')
                    ->label('Post Now')
                    ->icon('heroicon-o-paper-airplane')
                    ->visible(fn (SocialPost $record): bool => $record->isDispatchable() && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $ok = app(SocialDispatchService::class)->dispatch($record);
                        Notification::make()
                            ->title($ok ? 'Dispatched' : 'Dispatch failed: ' . $record->fresh()->error_message)
                            ->{$ok ? 'success' : 'danger'}()
                            ->send();
                    }),
                Tables\Actions\Action::make('reconcile')
                    ->label('Reconcile')
                    ->icon('heroicon-o-magnifying-glass-circle')
                    ->color('warning')
                    ->visible(fn (SocialPost $record): bool => $record->status === 'uncertain' && $record->platform === 'facebook' && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $outcome = app(SocialDispatchService::class)->reconcileFacebookPost($record);
                        Notification::make()
                            ->title(match ($outcome) {
                                'reconciled_published' => 'Post verified on Facebook and marked published',
                                'ambiguous' => 'Multiple matching posts found; manual verification required',
                                'not_found' => 'Post not found on recent Facebook Page feed',
                                default => 'Unable to reconcile with Facebook right now',
                            })
                            ->{$outcome === 'reconciled_published' ? 'success' : 'warning'}()
                            ->send();
                    }),
                Tables\Actions\Action::make('confirm_not_published_retry')
                    ->label('Confirm & Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Only confirm this if you verified on Facebook that the post was NOT published.')
                    ->visible(fn (SocialPost $record): bool => $record->status === 'uncertain' && $record->attempts < ($record->max_attempts ?: 3) && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $record->update(['status' => 'approved']);
                        $ok = app(SocialDispatchService::class)->dispatch($record);
                        Notification::make()
                            ->title($ok ? 'Dispatched after confirmation' : 'Dispatch failed: ' . $record->fresh()->error_message)
                            ->{$ok ? 'success' : 'danger'}()
                            ->send();
                    }),
                Tables\Actions\Action::make('retry_post')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->visible(fn (SocialPost $record): bool => $record->canRetry() && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $record->update(['status' => 'approved']);
                        $ok = app(SocialDispatchService::class)->dispatch($record);
                        Notification::make()
                            ->title($ok ? 'Retry succeeded' : 'Retry failed: ' . $record->fresh()->error_message)
                            ->{$ok ? 'success' : 'danger'}()
                            ->send();
                    }),
                Tables\Actions\Action::make('sync_metrics')
                    ->label('Metrics')
                    ->icon('heroicon-o-chart-bar')
                    ->visible(fn (SocialPost $record): bool => $record->platform === 'facebook' && filled($record->provider_post_id) && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (SocialPost $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $ok = app(SocialDispatchService::class)->fetchFacebookMetrics($record);
                        Notification::make()
                            ->title($ok ? 'Metrics synced' : 'Could not fetch metrics')
                            ->{$ok ? 'success' : 'warning'}()
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageSocialPosts::route('/'),
        ];
    }
}
