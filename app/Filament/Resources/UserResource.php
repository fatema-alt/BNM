<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Reporters & Users';

    protected static ?int $navigationSort = 3;

    public static function canViewAny(): bool
    {
        return in_array(auth()->user()?->role, ['super_admin', 'chief_editor'], true);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label('Full Name (English)')->required()->maxLength(150),
            Forms\Components\TextInput::make('name_bn')->label('Full Name (Bangla)')->maxLength(150),
            Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('role')
                ->options([
                    'super_admin' => 'Super Admin',
                    'chief_editor' => 'Chief Editor',
                    'sub_editor' => 'Sub-Editor',
                    'reporter' => 'Reporter',
                ])
                ->default('reporter')
                ->required(),
            Forms\Components\TextInput::make('password')
                ->password()
                ->revealable()
                ->required(fn (string $operation): bool => $operation === 'create')
                ->dehydrated(fn ($state): bool => filled($state))
                ->minLength(8),
            Forms\Components\TextInput::make('designation_bn')->label('Designation (Bangla)')->placeholder('নিজস্ব প্রতিবেদক'),
            Forms\Components\TextInput::make('designation_en')->label('Designation (English)')->placeholder('Staff Reporter'),
            Forms\Components\Textarea::make('bio_bn')->label('Bio (Bangla)')->rows(2),
            Forms\Components\Textarea::make('bio_en')->label('Bio (English)')->rows(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->description(fn (User $record): string => $record->name_bn ?? ''),
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('role')->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'super_admin' => 'danger',
                        'chief_editor' => 'success',
                        'sub_editor' => 'info',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('designation_bn')->label('Designation'),
                Tables\Columns\TextColumn::make('articles_count')->counts('articles')->label('Articles'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->visible(fn (User $record): bool => $record->id !== auth()->id()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageUsers::route('/'),
        ];
    }
}
