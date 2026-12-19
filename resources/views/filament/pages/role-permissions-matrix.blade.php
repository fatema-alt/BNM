<x-filament-panels::page>
    <form wire:submit="save" class="space-y-4">
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
            <table class="w-full text-left text-sm">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500 dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3">Action / Capability</th>
                        @foreach (\App\Support\PermissionMatrix::ROLES as $roleKey => $roleLabel)
                            <th class="px-4 py-3 text-center">{{ $roleLabel }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                    @foreach (\App\Support\PermissionMatrix::ACTIONS as $actionKey => $actionLabel)
                        <tr>
                            <td class="px-4 py-3 font-medium">{{ $actionLabel }}</td>
                            @foreach (\App\Support\PermissionMatrix::ROLES as $roleKey => $roleLabel)
                                @php
                                    $isSuperAdmin = auth()->user()?->role === 'super_admin';
                                    $isLockedForActor = ($roleKey === 'super_admin' && $actionKey === 'manage_users')
                                        || (! $isSuperAdmin && (in_array($roleKey, ['super_admin', auth()->user()?->role], true) || in_array($actionKey, ['manage_users', 'manage_ai', 'manage_ads'], true)));
                                @endphp
                                <td class="px-4 py-3 text-center">
                                    <input type="checkbox"
                                           wire:model="matrix.{{ $roleKey }}.{{ $actionKey }}"
                                           @disabled($isLockedForActor)
                                           class="h-4 w-4 rounded border-gray-300 text-emerald-600 disabled:opacity-50">
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
            Save Permissions Matrix
        </button>
    </form>
</x-filament-panels::page>
