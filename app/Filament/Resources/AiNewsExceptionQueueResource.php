<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiNewsExceptionQueueResource\Pages;
use App\Models\AiNewsExceptionQueue;
use App\Services\AiNewsroom\AutonomousPipelineService;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AiNewsExceptionQueueResource extends Resource
{
    protected static ?string $model = AiNewsExceptionQueue::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-triangle';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'Exception Queue';

    protected static ?string $slug = 'ai-news-exception-queue';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return \App\Support\PermissionMatrix::userCan('manage_ai');
    }

    public static function getNavigationBadge(): ?string
    {
        $open = AiNewsExceptionQueue::where('status', 'open')->count();

        return $open > 0 ? (string) $open : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('sourceArticle.original_headline')
                    ->label('Source Headline')
                    ->limit(45)
                    ->searchable(),
                Tables\Columns\TextColumn::make('reason_code')->badge()->color('warning'),
                Tables\Columns\TextColumn::make('severity')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'critical', 'high' => 'danger',
                        'medium' => 'warning',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('status')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'approved' => 'success',
                        'rejected' => 'danger',
                        default => 'warning',
                    }),
                Tables\Columns\TextColumn::make('details')->limit(50),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options([
                    'open' => 'Open',
                    'approved' => 'Approved',
                    'rejected' => 'Rejected',
                    'retried' => 'Retried',
                ]),
            ])
            ->actions([
                Tables\Actions\Action::make('approve_publish')
                    ->label('Approve & Publish')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (AiNewsExceptionQueue $record): bool => $record->status === 'open' && $record->draftArticle !== null)
                    ->action(function (AiNewsExceptionQueue $record) {
                        $record->draftArticle?->update(['status' => 'published', 'published_at' => now()]);
                        $record->sourceArticle?->update(['status' => 'published']);
                        $record->update(['status' => 'approved', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
                        Notification::make()->title('Draft approved and published')->success()->send();
                    }),
                Tables\Actions\Action::make('retry')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (AiNewsExceptionQueue $record): bool => $record->status === 'open' && $record->sourceArticle !== null)
                    ->action(function (AiNewsExceptionQueue $record, AutonomousPipelineService $pipeline) {
                        $record->update(['status' => 'retried', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
                        $pipeline->process($record->sourceArticle);
                        Notification::make()->title('Pipeline re-executed')->info()->send();
                    }),
                Tables\Actions\Action::make('reject')
                    ->label('Reject')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (AiNewsExceptionQueue $record): bool => $record->status === 'open')
                    ->action(function (AiNewsExceptionQueue $record) {
                        $record->update(['status' => 'rejected', 'resolved_by' => auth()->id(), 'resolved_at' => now()]);
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAiNewsExceptions::route('/'),
        ];
    }
}
