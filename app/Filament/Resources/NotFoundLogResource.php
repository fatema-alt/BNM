<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NotFoundLogResource\Pages;
use App\Models\NotFoundLog;
use App\Models\RedirectRule;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NotFoundLogResource extends Resource
{
    protected static ?string $model = NotFoundLog::class;

    protected static ?string $navigationIcon = 'heroicon-o-exclamation-circle';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = '404 Monitor';

    protected static ?int $navigationSort = 9;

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
        return false;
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

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('last_seen_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('path')->searchable(),
                Tables\Columns\TextColumn::make('hits')->numeric()->sortable(),
                Tables\Columns\TextColumn::make('referrer')->limit(40),
                Tables\Columns\TextColumn::make('last_seen_at')->since(),
            ])
            ->actions([
                Tables\Actions\Action::make('create_redirect')
                    ->label('Create 301 Redirect')
                    ->icon('heroicon-o-arrow-uturn-right')
                    ->form([
                        Forms\Components\TextInput::make('to_url')->label('Redirect To')->required(),
                    ])
                    ->action(function (NotFoundLog $record, array $data) {
                        RedirectRule::updateOrCreate(
                            ['from_path' => $record->path],
                            ['to_url' => $data['to_url'], 'status_code' => 301, 'is_active' => true]
                        );
                        Notification::make()->title('301 Redirect created')->success()->send();
                    }),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageNotFoundLogs::route('/'),
        ];
    }
}
