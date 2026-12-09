<?php

namespace App\Filament\Pages;

use App\Support\AuditLogger;
use App\Support\TotpHelper;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class TwoFactorChallenge extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'two-factor-challenge';

    protected static ?string $title = 'Two-Factor Authentication (2FA)';

    protected static string $view = 'filament.pages.two-factor-challenge';

    public string $code = '';

    public string $setupSecret = '';

    public string $qrUri = '';

    public function mount(): void
    {
        $user = auth()->user();
        if (! $user) {
            return;
        }

        if (! $user->two_factor_enabled) {
            if (blank($user->two_factor_secret)) {
                $user->update(['two_factor_secret' => TotpHelper::generateSecret()]);
            }

            $this->setupSecret = (string) $user->two_factor_secret;
            $this->qrUri = TotpHelper::provisioningUri($user->email, $this->setupSecret);
        }
    }

    public function verify(): void
    {
        $user = auth()->user();
        if (! $user || blank($user->two_factor_secret)) {
            return;
        }

        if (! TotpHelper::verifyCode((string) $user->two_factor_secret, $this->code)) {
            $this->addError('code', 'Invalid 6-digit authenticator code.');

            return;
        }

        if (! $user->two_factor_enabled) {
            $user->update([
                'two_factor_enabled' => true,
                'two_factor_confirmed_at' => now(),
            ]);
            AuditLogger::log('enabled_2fa', get_class($user), $user->id);
        }

        session(['admin_2fa_verified' => true]);

        Notification::make()->title('2FA verified')->success()->send();
        $this->redirect('/admin');
    }
}
