<?php

namespace App\Filament\Pages;

use App\Support\AuditLogger;
use App\Support\PermissionMatrix;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class RolePermissionsMatrix extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-shield-check';

    protected static ?string $navigationGroup = 'Editorial';

    protected static ?string $navigationLabel = 'Roles & Permissions';

    protected static ?string $title = 'Roles & Permissions Matrix';

    protected static ?int $navigationSort = 6;

    protected static string $view = 'filament.pages.role-permissions-matrix';

    /** @var array<string, array<string, bool>> */
    public array $matrix = [];

    public static function canAccess(): bool
    {
        return PermissionMatrix::userCan('manage_users');
    }

    public function mount(): void
    {
        $this->matrix = PermissionMatrix::matrix();
    }

    public function save(): void
    {
        PermissionMatrix::saveMatrix($this->matrix);
        AuditLogger::log('updated_role_permissions_matrix', 'Setting', null, ['roles' => array_keys($this->matrix)]);

        Notification::make()
            ->title('Permissions matrix saved')
            ->success()
            ->send();
    }
}
