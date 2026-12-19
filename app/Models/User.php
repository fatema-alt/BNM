<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'name_bn',
        'email',
        'password',
        'role',
        'designation_bn',
        'designation_en',
        'bio_bn',
        'bio_en',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_secret' => 'encrypted',
            'two_factor_enabled' => 'boolean',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (auth()->check() && auth()->user()?->role !== 'super_admin') {
                abort_if(
                    in_array($user->role, ['super_admin', 'chief_editor'], true),
                    403,
                    'Only Super Admin can assign privileged roles.'
                );
            }
        });

        static::updating(function (User $user) {
            if (! $user->isDirty('role')) {
                return;
            }

            if ($user->getOriginal('role') === 'super_admin' && $user->role !== 'super_admin') {
                $otherSuperAdmins = static::where('role', 'super_admin')->where('id', '!=', $user->id)->exists();
                abort_unless($otherSuperAdmins, 422, 'Cannot demote the last Super Admin.');
            }

            if (auth()->check()) {
                $actor = auth()->user();
                $actorRole = ((int) $actor?->id === (int) $user->id)
                    ? $user->getOriginal('role')
                    : $actor?->role;

                if ($actorRole !== 'super_admin') {
                    abort_if(
                        (int) $actor?->id === (int) $user->id,
                        403,
                        'You cannot change your own role.'
                    );
                    abort_if(
                        in_array($user->role, ['super_admin', 'chief_editor'], true),
                        403,
                        'Only Super Admin can assign privileged roles.'
                    );
                }
            }
        });

        static::deleting(function (User $user) {
            if ($user->role === 'super_admin') {
                $otherSuperAdmins = static::where('role', 'super_admin')->where('id', '!=', $user->id)->exists();
                abort_unless($otherSuperAdmins, 422, 'Cannot delete the last Super Admin.');
            }
        });
    }

    public function requiresTwoFactor(): bool
    {
        return in_array($this->role, ['super_admin', 'chief_editor'], true);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return in_array($this->role, ['super_admin', 'chief_editor', 'sub_editor', 'reporter'], true);
    }

    public function isEditor(): bool
    {
        return in_array($this->role, ['super_admin', 'chief_editor', 'sub_editor'], true);
    }

    public function articles(): HasMany
    {
        return $this->hasMany(Article::class, 'author_id');
    }

    public function displayName(string $locale = 'bn'): string
    {
        return $locale === 'bn' && filled($this->name_bn) ? $this->name_bn : $this->name;
    }

    public function displayDesignation(string $locale = 'bn'): string
    {
        if ($locale === 'bn') {
            return $this->designation_bn ?: 'নিজস্ব প্রতিবেদক';
        }

        return $this->designation_en ?: 'Staff Reporter';
    }
}
