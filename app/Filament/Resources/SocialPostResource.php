<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SocialPostResource\Pages;
use App\Models\Article;
use App\Models\SocialPost;
use App\Services\Portal\SocialDispatchService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SocialPostResource extends Resource
{
    protected static ?string $model = SocialPost::class;

    protected static ?string $navigationIcon = 'heroicon-o-share';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Social Scheduler';

    protected static ?int $navigationSort = 7;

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
            Forms\Components\Textarea::make('message')->rows(4)->required()->columnSpanFull(),
            Forms\Components\Select::make('status')
                ->options([
                    'pending' => 'Pending',
                    'scheduled' => 'Scheduled',
                    'published' => 'Published',
                    'failed' => 'Failed',
                ])
                ->default('scheduled'),
            Forms\Components\DateTimePicker::make('scheduled_at')->label('Schedule At'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('platform')->badge(),
                Tables\Columns\TextColumn::make('message')->limit(55),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'published' => 'success',
                    'failed' => 'danger',
                    'scheduled' => 'info',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('scheduled_at')->since(),
                Tables\Columns\TextColumn::make('published_at')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('dispatch_now')
                    ->label('Post Now')
                    ->icon('heroicon-o-paper-airplane')
                    ->action(function (SocialPost $record) {
                        $ok = app(SocialDispatchService::class)->dispatch($record);
                        Notification::make()
                            ->title($ok ? 'Dispatched' : 'Dispatch failed: ' . $record->error_message)
                            ->{$ok ? 'success' : 'danger'}()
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
