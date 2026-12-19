<?php

namespace App\Filament\Resources;

use App\Filament\Resources\NewsletterSubscriberResource\Pages;
use App\Models\NewsletterSubscriber;
use App\Support\PermissionMatrix;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class NewsletterSubscriberResource extends Resource
{
    protected static ?string $model = NewsletterSubscriber::class;

    protected static ?string $navigationIcon = 'heroicon-o-envelope';

    protected static ?string $navigationGroup = 'Layout & Ads';

    protected static ?string $navigationLabel = 'Newsletter & Digest';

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
            Forms\Components\TextInput::make('email')->email()->required()->unique(ignoreRecord: true),
            Forms\Components\Select::make('locale')->options(['bn' => 'Bangla', 'en' => 'English'])->default('bn'),
            Forms\Components\Select::make('status')->options(NewsletterSubscriber::STATUSES)->default('pending')->required(),
            Forms\Components\TextInput::make('source')->default('admin_import')->maxLength(40),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('subscribed_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('email')->searchable(),
                Tables\Columns\TextColumn::make('locale')->badge(),
                Tables\Columns\TextColumn::make('status')->badge()->color(fn (string $state) => match ($state) {
                    'active' => 'success',
                    'pending' => 'warning',
                    'bounced', 'suppressed' => 'danger',
                    default => 'gray',
                }),
                Tables\Columns\TextColumn::make('source')->badge(),
                Tables\Columns\TextColumn::make('verified_at')->since()->placeholder('Unverified'),
                Tables\Columns\TextColumn::make('unsubscribed_at')->since()->placeholder('—')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('subscribed_at')->since(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')->options(NewsletterSubscriber::STATUSES),
                Tables\Filters\SelectFilter::make('locale')->options(['bn' => 'Bangla', 'en' => 'English']),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManageNewsletterSubscribers::route('/'),
        ];
    }
}
