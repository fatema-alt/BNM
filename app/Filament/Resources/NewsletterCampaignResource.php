<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsletterCampaignResource\Pages;
use App\Models\Article;
use App\Models\NewsletterCampaign;
use App\Services\Portal\NewsletterCampaignDispatchService;
use App\Support\AuditLogger;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NewsletterCampaignResource extends Resource
{
    protected static ?string $model = NewsletterCampaign::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Newsletter Campaigns';

    protected static ?int $navigationSort = 6;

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
            Forms\Components\TextInput::make('title')->required()->maxLength(180),
            Forms\Components\TextInput::make('subject')->required()->maxLength(180),
            Forms\Components\Select::make('locale')->options(['bn' => 'Bangla', 'en' => 'English'])->default('bn')->required(),
            Forms\Components\Select::make('type')->options(NewsletterCampaign::TYPES)->default('daily_digest')->required(),
            Forms\Components\Select::make('status')->options(NewsletterCampaign::STATUSES)->default('draft')->required(),
            Forms\Components\DateTimePicker::make('scheduled_at')->label('Schedule At (optional)'),
            Forms\Components\Select::make('article_ids')
                ->label('Selected Published Articles')
                ->multiple()
                ->options(fn () => Article::published()->latest('published_at')->limit(50)->pluck('title', 'id'))
                ->searchable()
                ->columnSpanFull(),
            Forms\Components\Textarea::make('intro_text')->rows(2)->columnSpanFull(),
            Forms\Components\Textarea::make('closing_text')->rows(2)->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('title')->searchable()->limit(40),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('type')->badge(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'sent' => 'success',
                    'approved', 'scheduled', 'sending' => 'info',
                    'failed', 'partially_failed' => 'danger',
                    default => 'warning',
                }),
                Tables\Columns\TextColumn::make('sent_count')->label('Sent')->numeric(),
                Tables\Columns\TextColumn::make('delivered_count')->label('Delivered')->numeric(),
                Tables\Columns\TextColumn::make('bounced_count')->label('Bounced')->numeric(),
                Tables\Columns\TextColumn::make('scheduled_at')->since()->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('approve')
                    ->label('Approve')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (NewsletterCampaign $record): bool => in_array($record->status, ['draft', 'pending_approval'], true) && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (NewsletterCampaign $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $record->update([
                            'status' => $record->scheduled_at ? 'scheduled' : 'approved',
                            'approved_by' => auth()->id(),
                            'approved_at' => now(),
                        ]);
                        AuditLogger::log('newsletter_campaign_approved', NewsletterCampaign::class, $record->id);
                        Notification::make()->title('Campaign approved')->success()->send();
                    }),
                Tables\Actions\Action::make('dispatch_now')
                    ->label('Send Now')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->visible(fn (NewsletterCampaign $record): bool => $record->isApprovedForDispatch() && PermissionMatrix::userCan('manage_ads'))
                    ->action(function (NewsletterCampaign $record) {
                        abort_unless(PermissionMatrix::userCan('manage_ads'), 403);
                        $ok = app(NewsletterCampaignDispatchService::class)->dispatchCampaign($record);
                        Notification::make()
                            ->title($ok ? 'Campaign queued for delivery' : 'Campaign could not be dispatched')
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
            'index' => Pages\ManageNewsletterCampaigns::route('/'),
        ];
    }
}
