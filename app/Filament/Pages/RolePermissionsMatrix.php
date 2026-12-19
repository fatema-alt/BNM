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
        abort_unless(static::canAccess(), 403);

        $actor = auth()->user();
        $existing = PermissionMatrix::matrix();
        $matrix = $this->matrix;
        $sensitiveActions = ['manage_users', 'manage_ai', 'manage_ads'];

        if ($actor?->role !== 'super_admin') {
            foreach (PermissionMatrix::ROLES as $roleKey => $roleLabel) {
                $submittedRow = $matrix[$roleKey] ?? [];
                $existingRow = $existing[$roleKey] ?? [];

                // Non-super-admins cannot modify super_admin or their own role permissions
                if (in_array($roleKey, ['super_admin', $actor?->role], true)) {
                    foreach (PermissionMatrix::ACTIONS as $actionKey => $actionLabel) {
                        if (array_key_exists($actionKey, $submittedRow) && (bool) $submittedRow[$actionKey] !== (bool) ($existingRow[$actionKey] ?? false)) {
                            abort(403, 'You cannot modify permissions for your own role or Super Admin.');
                        }
                    }
                    $matrix[$roleKey] = $existingRow;

                    continue;
                }

                // Non-super-admins cannot grant sensitive permissions or permissions they do not hold
                foreach (PermissionMatrix::ACTIONS as $actionKey => $actionLabel) {
                    $newVal = (bool) ($submittedRow[$actionKey] ?? false);
                    $oldVal = (bool) ($existingRow[$actionKey] ?? false);
                    if ($newVal !== $oldVal && $newVal === true) {
                        abort_if(
                            in_array($actionKey, $sensitiveActions, true) || ! PermissionMatrix::userCan($actionKey, $actor),
                            403,
                            'You are not authorized to grant this permission.'
                        );
                    }
                }
            }
        }

        PermissionMatrix::saveMatrix($matrix);
        AuditLogger::log('updated_role_permissions_matrix', 'Setting', null, ['roles' => array_keys($matrix)]);

        Notification::make()
            ->title('Permissions matrix saved')
            ->success()
            ->send();
    }
}
