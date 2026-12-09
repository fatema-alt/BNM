<x-filament-panels::page>
    <div class="mx-auto max-w-md rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-700 dark:bg-gray-900">
        @if (! auth()->user()?->two_factor_enabled)
            <div class="mb-4 rounded-lg bg-amber-50 p-3.5 text-xs text-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                <strong>2FA Setup Required</strong> for Super Admin &amp; Chief Editor accounts. Add this key in Google Authenticator, Authy, or 1Password:
                <div class="mt-2 select-all rounded bg-white p-2 text-center font-mono text-sm font-bold tracking-widest text-gray-900 dark:bg-gray-800 dark:text-white">
                    {{ $setupSecret }}
                </div>
            </div>
        @else
            <p class="mb-4 text-sm text-gray-600 dark:text-slate-300">
                Enter the 6-digit code from your authenticator app to continue to BNM Newsroom.
            </p>
        @endif

        <form wire:submit="verify" class="space-y-4">
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500">6-Digit Code</label>
                <input type="text" wire:model="code" inputmode="numeric" maxlength="6" autofocus
                       placeholder="123456"
                       class="w-full rounded-lg border-gray-300 text-center font-mono text-lg tracking-widest dark:border-gray-700 dark:bg-gray-800">
                @error('code')
                    <p class="mt-1 text-xs font-semibold text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <button type="submit" class="w-full rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                Verify &amp; Continue
            </button>
        </form>
    </div>
</x-filament-panels::page>
