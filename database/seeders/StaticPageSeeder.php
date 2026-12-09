<?php

namespace Database\Seeders;

use App\Models\StaticPage;
use Illuminate\Database\Seeder;

class StaticPageSeeder extends Seeder
{
    public function run(): void
    {
        $pages = [
            [
                'slug' => 'about',
                'title_bn' => 'আমাদের সম্পর্কে',
                'title_en' => 'About Us',
                'body_bn' => '<p><strong>বাংলাদেশ নিউজ মিডিয়া (বিএনএম)</strong> একটি আধুনিক দ্বিভাষিক ডিজিটাল সংবাদ ও মাল্টিমিডিয়া প্ল্যাটফর্ম—<em>“তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!”</em></p><h3>আমাদের লক্ষ্য</h3><p>“সত্যের সন্ধানে · দেশের সেবায়” নীতিকে সামনে রেখে নারায়ণগঞ্জ, সারাদেশ এবং আন্তর্জাতিক অঙ্গনের যাচাইকৃত সংবাদ পরিবেশন করা।</p>',
                'body_en' => '<p><strong>Bangladesh News Media (BNM)</strong> is a bilingual digital news and multimedia platform bringing information, knowledge, and entertainment together.</p><h3>Our Mission</h3><p>Guided by <em>“In Search of Truth · Serving the Nation”</em>, we deliver verified reporting across Narayanganj, Bangladesh, and global affairs.</p>',
            ],
            [
                'slug' => 'contact',
                'title_bn' => 'যোগাযোগ',
                'title_en' => 'Contact Us',
                'body_bn' => '<p>সংবাদ, তথ্য, মতামত বা প্রাতিষ্ঠানিক প্রয়োজনে যোগাযোগ করুন:</p><ul><li><strong>কার্যালয়:</strong> নারায়ণগঞ্জ, বাংলাদেশ</li><li><strong>ইমেইল:</strong> bangladeshnewsmedia365@gmail.com</li><li><strong>ফেসবুক:</strong> @bangladeshnewsmediaofficial</li></ul>',
                'body_en' => '<p>Reach the Bangladesh News Media editorial and operations desk:</p><ul><li><strong>Office:</strong> Narayanganj, Bangladesh</li><li><strong>Email:</strong> bangladeshnewsmedia365@gmail.com</li><li><strong>Facebook:</strong> @bangladeshnewsmediaofficial</li></ul>',
            ],
            [
                'slug' => 'privacy',
                'title_bn' => 'গোপনীয়তা নীতি',
                'title_en' => 'Privacy Policy',
                'body_bn' => '<p>বাংলাদেশ নিউজ মিডিয়া (bangladeshnewsmedia.net) পাঠকদের ব্যক্তিগত তথ্যের গোপনীয়তাকে সর্বোচ্চ গুরুত্ব দেয়।</p><h3>কুকি ও বিশ্লেষণ</h3><p>পাঠকের পছন্দ (যেমন ডার্ক মোড ও বুকমার্ক) সংরক্ষণ এবং প্রাসঙ্গিক বিজ্ঞাপন দেখাতে ব্রাউজার কুকি ব্যবহৃত হতে পারে।</p>',
                'body_en' => '<p>Bangladesh News Media (bangladeshnewsmedia.net) respects reader privacy and handles data transparently.</p><h3>Cookies &amp; Analytics</h3><p>Browser storage and cookies may be used to remember reader preferences (such as dark mode and bookmarks) and serve relevant advertising.</p>',
            ],
            [
                'slug' => 'advertise',
                'title_bn' => 'বিজ্ঞাপন',
                'title_en' => 'Advertise With Us',
                'body_bn' => '<p>বাংলাদেশ নিউজ মিডিয়ার ওয়েবসাইট ও ৬১,০০০+ অনুসারীসমৃদ্ধ সামাজিক মাধ্যমে আপনার ব্র্যান্ড প্রচার করুন।</p><p>যোগাযোগ: <strong>bangladeshnewsmedia365@gmail.com</strong></p>',
                'body_en' => '<p>Promote your brand across our bilingual news portal and 61,000+ social media audience.</p><p>Contact: <strong>bangladeshnewsmedia365@gmail.com</strong></p>',
            ],
            [
                'slug' => 'editorial-policy',
                'title_bn' => 'সম্পাদকীয় নীতিমালা',
                'title_en' => 'Editorial Policy',
                'body_bn' => '<p>বাংলাদেশ নিউজ মিডিয়া বস্তুনিষ্ঠ, নিরপেক্ষ এবং তথ্য-যাচাইকৃত সাংবাদিকতায় বিশ্বাসী। প্রতিটি সংবাদ প্রকাশের আগে একাধিক নির্ভরযোগ্য সূত্র থেকে তথ্য যাচাই করা হয় এবং অনুমোদিত নয় এমন কোনো তথ্য বা গুজব প্রকাশ করা হয় না।</p>',
                'body_en' => '<p>Bangladesh News Media is committed to accurate, fair, and verified journalism. Every report undergoes source verification prior to publication, and unverified rumors or fabricated claims are strictly prohibited.</p>',
            ],
            [
                'slug' => 'corrections-policy',
                'title_bn' => 'সংশোধনী নীতি',
                'title_en' => 'Corrections Policy',
                'body_bn' => '<p>প্রকাশিত কোনো সংবাদে তথ্যগত ভুল বা বানানজনিত ত্রুটি ধরা পড়লে বাংলাদেশ নিউজ মিডিয়া দ্রুত তা সংশোধন করে এবং প্রয়োজনে সংশোধনীর কারণ স্পষ্টভাবে উল্লেখ করে। ভুল তথ্য সংশোধনের জন্য ইমেইল করুন: bangladeshnewsmedia365@gmail.com</p>',
                'body_en' => '<p>When a factual error is identified in published coverage, Bangladesh News Media corrects it promptly and notes material updates transparently. Report corrections to: bangladeshnewsmedia365@gmail.com</p>',
            ],
            [
                'slug' => 'terms',
                'title_bn' => 'নীতি ও শর্ত',
                'title_en' => 'Terms & Conditions',
                'body_bn' => '<p>bangladeshnewsmedia.net ব্যবহারের মাধ্যমে আপনি আমাদের কপিরাইট ও ব্যবহারের শর্তাবলি মেনে নিচ্ছেন। প্রকাশিত কোনো লেখা, ছবি বা ভিডিও অনুমতি ছাড়া বাণিজ্যিকভাবে পুনঃপ্রকাশ করা যাবে না।</p>',
                'body_en' => '<p>By accessing bangladeshnewsmedia.net, you agree to our copyright and usage terms. Published articles, graphics, and videos may not be commercially reproduced without prior written permission.</p>',
            ],
        ];

        foreach ($pages as $page) {
            StaticPage::updateOrCreate(['slug' => $page['slug']], array_merge($page, ['is_published' => true]));
        }
    }
}
