<?php

namespace App\Support;

use App\Models\AiNewsSetting;
use App\Models\User;

class PermissionMatrix
{
    /** @var array<string, string> */
    public const ROLES = [
        'super_admin' => 'Super Admin',
        'chief_editor' => 'Chief Editor',
        'sub_editor' => 'Sub-Editor',
        'reporter' => 'Reporter',
    ];

    /** @var array<string, string> */
    public const ACTIONS = [
        'create_article' => 'Create Articles',
        'edit_own_article' => 'Edit Own Articles',
        'edit_all_articles' => 'Edit All Articles',
        'publish_article' => 'Publish / Unpublish',
        'delete_article' => 'Delete / Trash Articles',
        'manage_breaking' => 'Manage Breaking Ticker',
        'manage_ads' => 'Manage Ads & Layout',
        'manage_ai' => 'Manage AI Newsroom',
        'manage_users' => 'Manage Users & Roles',
    ];

    /**
     * @return array<string, array<string, bool>>
     */
    public static function defaults(): array
    {
        return [
            'super_admin' => array_fill_keys(array_keys(self::ACTIONS), true),
            'chief_editor' => array_fill_keys(array_keys(self::ACTIONS), true),
            'sub_editor' => [
                'create_article' => true,
                'edit_own_article' => true,
                'edit_all_articles' => true,
                'publish_article' => true,
                'delete_article' => false,
                'manage_breaking' => true,
                'manage_ads' => false,
                'manage_ai' => false,
                'manage_users' => false,
            ],
            'reporter' => [
                'create_article' => true,
                'edit_own_article' => true,
                'edit_all_articles' => false,
                'publish_article' => false,
                'delete_article' => false,
                'manage_breaking' => false,
                'manage_ads' => false,
                'manage_ai' => false,
                'manage_users' => false,
            ],
        ];
    }

    /**
     * @return array<string, array<string, bool>>
     */
    public static function matrix(): array
    {
        $raw = AiNewsSetting::getValue('role_permissions_matrix');
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        $defaults = self::defaults();

        if (! is_array($decoded)) {
            return $defaults;
        }

        foreach ($defaults as $role => $actions) {
            foreach ($actions as $action => $defaultAllowed) {
                $defaults[$role][$action] = (bool) ($decoded[$role][$action] ?? $defaultAllowed);
            }
        }

        // Super Admin always retains user/role management to prevent lockout
        $defaults['super_admin']['manage_users'] = true;

        return $defaults;
    }

    /**
     * @param  array<string, array<string, bool>>  $matrix
     */
    public static function saveMatrix(array $matrix): void
    {
        $matrix['super_admin']['manage_users'] = true;
        AiNewsSetting::setValue('role_permissions_matrix', json_encode($matrix));
    }

    public static function userCan(string $action, ?User $user = null): bool
    {
        $user ??= auth()->user();
        if (! $user instanceof User) {
            return false;
        }

        $matrix = self::matrix();

        return (bool) ($matrix[$user->role][$action] ?? false);
    }
}
