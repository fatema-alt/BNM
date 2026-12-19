@extends('layouts.portal')

@section('title', ($locale === 'en' ? 'Confirm Subscription' : 'সাবস্ক্রিপশন নিশ্চিত করুন') . ' | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-xl px-5 py-16 text-center">
        <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-bold text-[#0a6b3d] dark:text-emerald-400">
                {{ $locale === 'en' ? 'Confirm Your Email Subscription' : 'আপনার ইমেইল সাবস্ক্রিপশন নিশ্চিত করুন' }}
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-slate-300">
                {{ $locale === 'en'
                    ? 'Click the button below to activate your Bangladesh News Media newsletter subscription.'
                    : 'বাংলাদেশ নিউজ মিডিয়ার নিউজলেটার সাবস্ক্রিপশন সক্রিয় করতে নিচের বাটনে ক্লিক করুন।' }}
            </p>

            <form action="{{ $confirmUrl }}" method="POST" class="mt-6">
                @csrf
                <button type="submit" class="rounded-lg bg-[#0a6b3d] px-6 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
                    {{ $locale === 'en' ? 'Activate Subscription' : 'সাবস্ক্রিপশন সক্রিয় করুন' }}
                </button>
            </form>
        </div>
    </div>
@endsection
