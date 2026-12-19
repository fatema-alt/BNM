@extends('layouts.portal')

@section('title', 'Newsletter Preferences | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-2xl px-5 py-12">
        <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-bold text-[#0a6b3d] dark:text-emerald-400">Newsletter Preferences</h1>
            <p class="mt-1 text-xs text-gray-500">{{ $subscriber->email }}</p>

            @if (session('preferences_saved'))
                <div class="mt-4 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800">
                    {{ session('preferences_saved') }}
                </div>
            @endif

            <form action="{{ $updateUrl }}" method="POST" class="mt-6 space-y-6">
                @csrf
                <div>
                    <label class="mb-2 block text-sm font-bold">Preferred Language</label>
                    <select name="locale" class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:border-slate-700 dark:bg-slate-800">
                        <option value="bn" @selected($subscriber->locale === 'bn')>বাংলা (Bangla)</option>
                        <option value="en" @selected($subscriber->locale === 'en')>English</option>
                    </select>
                </div>

                @php $freqs = $subscriber->preferences['frequencies'] ?? ['daily']; @endphp
                <div>
                    <label class="mb-2 block text-sm font-bold">Newsletter Types</label>
                    <div class="space-y-2 text-sm">
                        <label class="flex items-center gap-2"><input type="checkbox" name="frequencies[]" value="daily" @checked(in_array('daily', $freqs, true))> Daily Newsletter</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="frequencies[]" value="weekly" @checked(in_array('weekly', $freqs, true))> Weekly Newsletter</label>
                        <label class="flex items-center gap-2"><input type="checkbox" name="frequencies[]" value="breaking" @checked(in_array('breaking', $freqs, true))> Breaking News Alerts</label>
                    </div>
                </div>

                @php $selectedCats = $subscriber->preferences['categories'] ?? []; @endphp
                <div>
                    <label class="mb-2 block text-sm font-bold">Topics &amp; Categories</label>
                    <div class="grid grid-cols-2 gap-2 text-sm sm:grid-cols-3">
                        @foreach ($categories as $cat)
                            <label class="flex items-center gap-2">
                                <input type="checkbox" name="categories[]" value="{{ $cat->id }}" @checked(in_array($cat->id, $selectedCats, true))>
                                <span>{{ $cat->label($subscriber->locale ?? 'bn') }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-4 border-t border-gray-200 pt-4 dark:border-slate-800">
                    <button type="submit" class="rounded-lg bg-[#0a6b3d] px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                        Save Preferences
                    </button>
                    <a href="{{ $unsubscribeUrl }}" class="text-xs font-semibold text-red-600 hover:underline">
                        Unsubscribe from all newsletters
                    </a>
                </div>
            </form>
        </div>
    </div>
@endsection
