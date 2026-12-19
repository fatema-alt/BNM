<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}

        <div class="flex items-center justify-between">
            <div class="text-xs text-gray-500">
                Live URLs: <code>/promote</code> (Bangla) and <code>/en/promote</code> (English)
            </div>
            <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                Save Landing Page &amp; Calendar Settings
            </button>
        </div>
    </form>
</x-filament-panels::page>
