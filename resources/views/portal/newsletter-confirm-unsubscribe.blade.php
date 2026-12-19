@extends('layouts.portal')

@section('title', ($locale === 'en' ? 'Confirm Unsubscribe' : 'আনসাবস্ক্রাইব নিশ্চিত করুন') . ' | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-xl px-5 py-16 text-center">
        <div class="rounded-xl border border-gray-200 bg-white p-8 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h1 class="text-2xl font-bold text-[#c8102e]">
                {{ $locale === 'en' ? 'Unsubscribe from Newsletters' : 'নিউজলেটার থেকে আনসাবস্ক্রাইব করুন' }}
            </h1>
            <p class="mt-3 text-sm leading-relaxed text-gray-600 dark:text-slate-300">
                {{ $locale === 'en'
                    ? 'Click the button below to immediately stop receiving Bangladesh News Media newsletters.'
                    : 'বাংলাদেশ নিউজ মিডিয়ার নিউজলেটার পাঠানো অবিলম্বে বন্ধ করতে নিচের বাটনে ক্লিক করুন।' }}
            </p>

            <form action="{{ $confirmUrl }}" method="POST" class="mt-6 flex flex-wrap justify-center gap-3">
                @csrf
                <button type="submit" class="rounded-lg bg-[#c8102e] px-6 py-2.5 text-sm font-bold text-white hover:bg-red-700">
                    {{ $locale === 'en' ? 'Confirm Unsubscribe' : 'আনসাবস্ক্রাইব নিশ্চিত করুন' }}
                </button>
                <a href="{{ route('bn.home') }}" class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-semibold hover:bg-gray-50 dark:border-slate-700">
                    {{ $locale === 'en' ? 'Cancel' : 'বাতিল করুন' }}
                </a>
            </form>
        </div>
    </div>
@endsection
