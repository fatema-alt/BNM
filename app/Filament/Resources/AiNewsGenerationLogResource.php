<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AiNewsGenerationLogResource\Pages;
use App\Models\AiNewsGenerationLog;
use App\Services\AiNewsroom\AutonomousPipelineService;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AiNewsGenerationLogResource extends Resource
{
    protected static ?string $model = AiNewsGenerationLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static ?string $navigationGroup = 'AI Newsroom';

    protected static ?string $navigationLabel = 'Automation Logs';

    protected static ?int $navigationSort = 4;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('source.name')->label('Source')->searchable(),
                Tables\Columns\TextColumn::make('generated_headline')->limit(45)->searchable(),
                Tables\Columns\TextColumn::make('ai_provider')->label('Provider'),
                Tables\Columns\TextColumn::make('ai_model')->label('Model'),
                Tables\Columns\TextColumn::make('image_status')->badge(),
                Tables\Columns\TextColumn::make('verification_status')->badge(),
                Tables\Columns\TextColumn::make('publishing_status')->badge(),
                Tables\Columns\TextColumn::make('duration_ms')->suffix(' ms')->label('Duration'),
                Tables\Columns\TextColumn::make('cost_estimate_usd')->prefix('$')->label('Cost'),
                Tables\Columns\TextColumn::make('created_at')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('retry_pipeline')
                    ->label('Retry')
                    ->icon('heroicon-o-arrow-path')
                    ->visible(fn (AiNewsGenerationLog $record): bool => $record->sourceArticle !== null && $record->publishing_status === 'failed')
                    ->action(function (AiNewsGenerationLog $record, AutonomousPipelineService $pipeline) {
                        $pipeline->process($record->sourceArticle);
                        Notification::make()->title('Retried article pipeline')->info()->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageAiNewsLogs::route('/'),
        ];
    }
}
