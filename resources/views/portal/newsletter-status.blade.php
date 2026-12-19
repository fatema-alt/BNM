@extends('layouts.portal')

@section('title', $title . ' | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-xl px-5 py-16 text-center">
        <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-bold text-[#0a6b3d] dark:text-emerald-400">{{ $title }}</h1>
            <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-slate-300">{{ $message }}</p>

            <div class="mt-6 flex flex-wrap justify-center gap-3">
                @if (! empty($preferencesUrl))
                    <a href="{{ $preferencesUrl }}" class="rounded-lg bg-[#0a6b3d] px-4 py-2 text-sm font-bold text-white hover:bg-emerald-800">
                        Manage Preferences
                    </a>
                @endif
                <a href="{{ route('bn.home') }}" class="rounded-lg border border-gray-300 px-4 py-2 text-sm font-semibold hover:bg-gray-50 dark:border-slate-700">
                    Back to Home
                </a>
            </div>
        </div>
    </div>
@endsection
