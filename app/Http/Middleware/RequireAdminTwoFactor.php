<?php

namespace App\Http\Middleware;

use App\Filament\Pages\TwoFactorChallenge;
use App\Models\AiNewsSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireAdminTwoFactor
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! session('enforce_2fa_in_tests') && AiNewsSetting::getValue('enforce_admin_2fa', '0') !== '1') {
            return $next($request);
        }

        $user = auth()->user();
        if (! $user || ! method_exists($user, 'requiresTwoFactor') || ! $user->requiresTwoFactor()) {
            return $next($request);
        }

        if ($request->routeIs('filament.admin.auth.*', 'filament.admin.pages.two-factor-challenge') || $request->is('admin/two-factor-challenge', 'admin/logout', 'livewire/*')) {
            return $next($request);
        }

        if (! session('admin_2fa_verified')) {
            return redirect()->to(TwoFactorChallenge::getUrl());
        }

        return $next($request);
    }
}
