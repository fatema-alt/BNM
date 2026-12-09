@extends('layouts.portal')

@section('title', $pageTitle . ' | Bangladesh News Media')

@section('content')
    <div class="mx-auto max-w-4xl px-4 py-8">
        <div class="mb-6 border-b-2 border-emerald-700 pb-3">
            <h1 class="text-2xl font-extrabold text-gray-900 sm:text-3xl dark:text-white">{{ $pageTitle }}</h1>
            <p class="mt-1 text-xs text-gray-500 dark:text-slate-400">
                Bangladesh News Media (BNM) · {{ $locale === 'bn' ? 'সত্যের সন্ধানে · দেশের সেবায়' : 'In Search of Truth · Serving the Nation' }}
            </p>
        </div>

        <div class="article-prose rounded-xl border border-gray-200 bg-white p-6 text-gray-800 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-200">
            @if (filled($pageBody ?? null))
                {!! $pageBody !!}
            @elseif ($pageKey === 'about')
                @if ($locale === 'bn')
                    <p><strong>বাংলাদেশ নিউজ মিডিয়া (বিএনএম)</strong> একটি আধুনিক দ্বিভাষিক ডিজিটাল সংবাদ ও মাল্টিমিডিয়া প্ল্যাটফর্ম—<em>“তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!”</em> মূলমন্ত্র নিয়ে আমরা নারায়ণগঞ্জ ও সারাদেশের নির্ভরযোগ্য সংবাদ, বিশ্লেষণ, ভিডিও প্রতিবেদন এবং রিলস পরিবেশন করে থাকি।</p>
                    <h3>আমাদের লক্ষ্য</h3>
                    <p>“সত্যের সন্ধানে · দেশের সেবায়” নীতিকে সামনে রেখে দ্রুত, যাচাইকৃত ও দায়িত্বশীল সাংবাদিকতা পাঠকের কাছে পৌঁছে দেওয়া।</p>
                @else
                    <p><strong>Bangladesh News Media (BNM)</strong> is a bilingual digital news and multimedia platform delivering verified journalism, knowledge features, and video/Reel storytelling across Narayanganj, Bangladesh, and the global Bengali diaspora.</p>
                    <h3>Our Mission</h3>
                    <p>Guided by <em>“In Search of Truth · Serving the Nation”</em>, BNM brings information, knowledge, and entertainment together on one trusted platform.</p>
                @endif
            @elseif ($pageKey === 'contact')
                @if ($locale === 'bn')
                    <p>সংবাদ, তথ্য, মতামত বা প্রাতিষ্ঠানিক প্রয়োজনে আমাদের সাথে যোগাযোগ করুন:</p>
                    <ul>
                        <li><strong>কার্যালয়:</strong> নারায়ণগঞ্জ, বাংলাদেশ</li>
                        <li><strong>ইমেইল:</strong> <a href="mailto:bangladeshnewsmedia365@gmail.com" class="text-emerald-700 underline">bangladeshnewsmedia365@gmail.com</a></li>
                        <li><strong>ফেসবুক:</strong> <a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener" class="text-emerald-700 underline">@bangladeshnewsmediaofficial</a></li>
                        <li><strong>ইউটিউব:</strong> <a href="https://www.youtube.com/@bangladeshnewsmedia" target="_blank" rel="noopener" class="text-emerald-700 underline">@bangladeshnewsmedia</a></li>
                    </ul>
                @else
                    <p>Reach the Bangladesh News Media editorial and operations desk:</p>
                    <ul>
                        <li><strong>Office:</strong> Narayanganj, Bangladesh</li>
                        <li><strong>Email:</strong> <a href="mailto:bangladeshnewsmedia365@gmail.com" class="text-emerald-700 underline">bangladeshnewsmedia365@gmail.com</a></li>
                        <li><strong>Facebook:</strong> <a href="https://www.facebook.com/bangladeshnewsmediaofficial" target="_blank" rel="noopener" class="text-emerald-700 underline">@bangladeshnewsmediaofficial</a></li>
                        <li><strong>YouTube:</strong> <a href="https://www.youtube.com/@bangladeshnewsmedia" target="_blank" rel="noopener" class="text-emerald-700 underline">@bangladeshnewsmedia</a></li>
                    </ul>
                @endif
            @elseif ($pageKey === 'privacy')
                @if ($locale === 'bn')
                    <p>বাংলাদেশ নিউজ মিডিয়া (bangladeshnewsmedia.net) পাঠকদের ব্যক্তিগত তথ্যের গোপনীয়তাকে সর্বোচ্চ গুরুত্ব দেয়।</p>
                    <h3>তথ্য সংগ্রহ ও কুকি</h3>
                    <p>পাঠকের পড়ার অভিজ্ঞতা উন্নত করতে, ডার্ক মোড ও বুকমার্ক সংরক্ষণে এবং বিজ্ঞাপন প্রদর্শনে ব্রাউজারের সাধারণ লোকাল স্টোরেজ ও কুকি ব্যবহৃত হতে পারে। তৃতীয় পক্ষের বিজ্ঞাপনদাতা (যেমন Google AdSense) প্রাসঙ্গিক বিজ্ঞাপন দেখাতে কুকি ব্যবহার করতে পারে।</p>
                    <h3>যোগাযোগ</h3>
                    <p>গোপনীয়তা সংক্রান্ত যেকোনো প্রশ্নে ইমেইল করুন: bangladeshnewsmedia365@gmail.com</p>
                @else
                    <p>Bangladesh News Media (bangladeshnewsmedia.net) respects reader privacy and handles data transparently.</p>
                    <h3>Cookies &amp; Analytics</h3>
                    <p>We use browser storage for reader preferences (such as dark mode and bookmarks) and standard analytics/advertising partners (such as Google AdSense) to measure traffic and serve relevant ads.</p>
                    <h3>Contact</h3>
                    <p>For privacy inquiries, email: bangladeshnewsmedia365@gmail.com</p>
                @endif
            @elseif ($pageKey === 'advertise')
                @if ($locale === 'bn')
                    <p>বাংলাদেশ নিউজ মিডিয়ার ওয়েবসাইট এবং ৬১,০০০+ অনুসারীসমৃদ্ধ ফেসবুক ও ইউটিউব চ্যানেলে আপনার ব্র্যান্ড বা প্রতিষ্ঠানের বিজ্ঞাপন প্রচার করুন।</p>
                    <h3>বিজ্ঞাপনের স্থানসমূহ</h3>
                    <ul>
                        <li>হোমপেজ টপ লিডারবোর্ড ব্যানার (৭২৮×৯০)</li>
                        <li>সাইডবার স্পনসর বক্স (৩০০×২৫০)</li>
                        <li>সংবাদের ভেতরে নেটিভ ব্যানার ও স্পনসরড ভিডিও/রিলস</li>
                    </ul>
                    <p>বিজ্ঞাপন ও স্পনসরশিপের জন্য যোগাযোগ করুন: <strong>bangladeshnewsmedia365@gmail.com</strong></p>
                @else
                    <p>Promote your brand across Bangladesh News Media's bilingual news portal and our 61,000+ follower Facebook and YouTube audience.</p>
                    <h3>Available Formats</h3>
                    <ul>
                        <li>Homepage Top Leaderboard Banner (728×90)</li>
                        <li>Right Sidebar Sponsor Box (300×250)</li>
                        <li>In-Article Native Banners &amp; Sponsored Video/Reel Features</li>
                    </ul>
                    <p>For rate cards and bookings, email: <strong>bangladeshnewsmedia365@gmail.com</strong></p>
                @endif
            @endif
        </div>
    </div>
@endsection
