<x-filament-panels::page>
    <form wire:submit="save" class="max-w-3xl space-y-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        {{-- OneSignal Section --}}
        <div class="space-y-4 border-b border-gray-200 pb-6 dark:border-gray-700">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">OneSignal Web Push Alerts</h3>
            <div class="flex flex-wrap gap-6">
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="onesignalEnabled" class="rounded border-gray-300 text-emerald-600">
                    <span>Enable OneSignal Push</span>
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="checkbox" wire:model="onesignalBreakingOnly" class="rounded border-gray-300 text-emerald-600">
                    <span>Breaking News Only</span>
                </label>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500">OneSignal App ID</label>
                <input type="text" wire:model="onesignalAppId" placeholder="xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500">OneSignal REST API Key (leave blank to keep existing)</label>
                <input type="password" wire:model="onesignalRestApiKey" placeholder="Stored encrypted" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>
        </div>

        {{-- Facebook Auto-Share Section --}}
        <div class="space-y-4">
            <h3 class="text-base font-bold text-gray-900 dark:text-white">Facebook Page Auto-Share (@bangladeshnewsmediaofficial)</h3>
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="checkbox" wire:model="fbAutoShareEnabled" class="rounded border-gray-300 text-emerald-600">
                <span>Automatically share newly published articles to Facebook Page</span>
            </label>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500">Facebook Page ID</label>
                <input type="text" wire:model="fbPageId" placeholder="e.g. 102938475610293" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold text-gray-500">Page Access Token (leave blank to keep existing)</label>
                <input type="password" wire:model="fbPageAccessToken" placeholder="Stored encrypted" class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            </div>
        </div>

        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
            Save Distribution Settings
        </button>
    </form>
</x-filament-panels::page>
