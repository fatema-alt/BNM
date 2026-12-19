<?php

namespace App\Filament\Resources;

use App\Filament\Resources\MediaItemResource\Pages;
use App\Models\MediaItem;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class MediaItemResource extends Resource
{
    protected static ?string $model = MediaItem::class;

    protected static ?string $navigationIcon = 'heroicon-o-photo';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Media Library';

    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return PermissionMatrix::userCan('create_article')
            || PermissionMatrix::userCan('edit_own_article')
            || PermissionMatrix::userCan('edit_all_articles');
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
        return PermissionMatrix::userCan('edit_all_articles')
            || (PermissionMatrix::userCan('edit_own_article') && (int) $record->uploaded_by === (int) auth()->id());
    }

    public static function canDelete(Model $record): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function canDeleteAny(): bool
    {
        return PermissionMatrix::userCan('delete_article');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Upload & Reuse Media')
                ->columns(2)
                ->schema([
                    Forms\Components\FileUpload::make('file_path')
                        ->label('Image File')
                        ->image()
                        ->directory('library')
                        ->imageEditor()
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\TextInput::make('title')
                        ->label('Media Title')
                        ->required()
                        ->maxLength(180),
                    Forms\Components\TextInput::make('alt_text')
                        ->label('Alt Text (SEO & Accessibility)')
                        ->maxLength(180),
                    Forms\Components\TextInput::make('caption')
                        ->label('Default Caption')
                        ->maxLength(255)
                        ->columnSpanFull(),
                ]),

            Forms\Components\Section::make('Credit, Source & License')
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('credit_type')
                        ->label('Credit Type')
                        ->options(MediaItem::CREDIT_TYPES)
                        ->default('BNM')
                        ->required(),
                    Forms\Components\TextInput::make('photographer')
                        ->label('Photographer / Illustrator / Agency Name')
                        ->placeholder('e.g. BNM Desk / Reuters / AI Newsroom')
                        ->maxLength(120),
                    Forms\Components\TextInput::make('source')
                        ->label('Source')
                        ->placeholder('e.g. BNM Staff, AP, Unsplash')
                        ->maxLength(120),
                    Forms\Components\Select::make('license')
                        ->label('License')
                        ->options(MediaItem::LICENSES)
                        ->default('All Rights Reserved')
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\ImageColumn::make('file_path')
                    ->label('Preview')
                    ->disk('public')
                    ->height(48),
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->limit(40)
                    ->description(fn (MediaItem $record): string => $record->alt_text ?? ''),
                Tables\Columns\TextColumn::make('credit_type')
                    ->label('Credit')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => MediaItem::CREDIT_TYPES[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        'Illustration' => 'info',
                        'Agency' => 'warning',
                        default => 'success',
                    }),
                Tables\Columns\TextColumn::make('photographer')->label('By')->placeholder('—'),
                Tables\Columns\TextColumn::make('license')->badge()->color('gray'),
                Tables\Columns\IconColumn::make('webp_path')
                    ->label('WebP')
                    ->boolean()
                    ->getStateUsing(fn (MediaItem $record): bool => filled($record->webp_path)),
                Tables\Columns\TextColumn::make('articles_count')->counts('articles')->label('Used'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('credit_type')->options(MediaItem::CREDIT_TYPES),
                Tables\Filters\SelectFilter::make('license')->options(MediaItem::LICENSES),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListMediaItems::route('/'),
            'create' => Pages\CreateMediaItem::route('/create'),
            'edit' => Pages\EditMediaItem::route('/{record}/edit'),
        ];
    }
}
