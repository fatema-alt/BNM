<?php

namespace App\Filament\Resources\ArticleResource\RelationManagers;

use App\Filament\Resources\ArticleResource;
use App\Models\ArticleRevision;
use App\Support\AuditLogger;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class RevisionsRelationManager extends RelationManager
{
    protected static string $relationship = 'revisions';

    protected static ?string $title = 'Version History (Revisions)';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return ArticleResource::canEdit($ownerRecord);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('created_at')->label('Saved At')->dateTime('d M Y H:i')->sortable(),
                Tables\Columns\TextColumn::make('user.name')->label('Edited By')->placeholder('System'),
                Tables\Columns\TextColumn::make('title')->limit(50),
                Tables\Columns\TextColumn::make('correction_note')->limit(35)->placeholder('—'),
            ])
            ->actions([
                Tables\Actions\Action::make('restore_revision')
                    ->label('Restore Version')
                    ->icon('heroicon-o-arrow-uturn-left')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->visible(fn (): bool => ArticleResource::canEdit($this->getOwnerRecord()))
                    ->action(function (ArticleRevision $record) {
                        $article = $this->getOwnerRecord();
                        abort_unless(ArticleResource::canEdit($article), 403);
                        $article->update([
                            'title' => $record->title,
                            'subtitle' => $record->subtitle,
                            'excerpt' => $record->excerpt,
                            'body' => $record->body,
                            'correction_note' => $record->correction_note,
                        ]);

                        AuditLogger::log('article_revision_restored', get_class($article), $article->id, [
                            'revision_id' => $record->id,
                        ]);

                        Notification::make()->title('Revision restored')->success()->send();
                    }),
            ]);
    }
}
