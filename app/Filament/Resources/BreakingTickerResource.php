<?php

namespace App\Filament\Resources;

use App\Filament\Resources\BreakingTickerResource\Pages;
use App\Models\Article;
use App\Models\BreakingTicker;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Http;

class BreakingTickerResource extends Resource
{
    protected static ?string $model = BreakingTicker::class;

    protected static ?string $navigationIcon = 'heroicon-o-bolt';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Breaking News';

    protected static ?int $navigationSort = 4;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('manage_breaking');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('locale')
                ->options(['bn' => 'বাংলা', 'en' => 'English'])
                ->default('bn')
                ->live()
                ->required(),
            Forms\Components\Select::make('article_id')
                ->label('Link Existing Article (Optional)')
                ->options(fn (Forms\Get $get) => Article::published()
                    ->where('locale', $get('locale') ?? 'bn')
                    ->latest('published_at')
                    ->limit(60)
                    ->pluck('title', 'id'))
                ->searchable()
                ->live()
                ->afterStateUpdated(function (?int $state, Forms\Set $set, Forms\Get $get) {
                    if ($state && blank($get('title'))) {
                        $article = Article::find($state);
                        if ($article) {
                            $set('title', $article->title);
                        }
                    }
                }),
            Forms\Components\TextInput::make('title')
                ->label('Ticker Headline')
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('url')
                ->label('Custom URL (Optional)')
                ->url(),
            Forms\Components\TextInput::make('sort_order')
                ->numeric()
                ->default(0),
            Forms\Components\DateTimePicker::make('expires_at')
                ->label('Auto-Expire At (Optional)'),
            Forms\Components\Toggle::make('is_active')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                Tables\Columns\TextColumn::make('sort_order')->label('#')->sortable(),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('title')->searchable()->limit(55),
                Tables\Columns\IconColumn::make('is_active')->boolean(),
                Tables\Columns\TextColumn::make('expires_at')->dateTime('d M H:i')->placeholder('No expiry'),
            ])
            ->actions([
                Tables\Actions\Action::make('push_alert')
                    ->label('Push Alert')
                    ->icon('heroicon-o-bell-alert')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => PermissionMatrix::userCan('manage_breaking'))
                    ->action(function (BreakingTicker $record) {
                        abort_unless(PermissionMatrix::userCan('manage_breaking'), 403);
                        if ($record->article) {
                            $sent = app(\App\Services\Distribution\OneSignalService::class)->sendArticleNotification($record->article, force: true);
                        } else {
                            $appId = \App\Models\AiNewsSetting::getValue('onesignal_app_id');
                            $restKey = \App\Models\AiNewsSetting::getEncrypted('onesignal_rest_api_key');
                            $sent = false;
                            if (filled($appId) && filled($restKey)) {
                                $res = Http::timeout(15)
                                    ->withHeaders(['Authorization' => 'Key ' . $restKey])
                                    ->post('https://api.onesignal.com/notifications', [
                                        'app_id' => $appId,
                                        'included_segments' => ['All'],
                                        'headings' => ['en' => 'BREAKING NEWS'],
                                        'contents' => ['en' => $record->title],
                                        'url' => $record->targetUrl(),
                                    ]);
                                $sent = $res->successful();
                            }
                        }

                        Notification::make()
                            ->title($sent ? 'Breaking push alert sent!' : 'OneSignal not configured (set App ID & REST key in Push & Social)')
                            ->status($sent ? 'success' : 'warning')
                            ->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageBreakingTickers::route('/'),
        ];
    }
}
