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
