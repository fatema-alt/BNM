<?php

namespace Database\Seeders;

use App\Models\AdPlacement;
use App\Models\Article;
use App\Models\Category;
use App\Models\HomepageSlot;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class NewsPortalSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@bangladeshnewsmedia.net'],
            [
                'name' => 'Editor In Chief',
                'name_bn' => 'সম্পাদকীয় ডেস্ক',
                'password' => Hash::make('password'),
                'role' => 'super_admin',
                'designation_bn' => 'প্রধান সম্পাদক',
                'designation_en' => 'Editor-in-Chief',
                'bio_bn' => 'বাংলাদেশ নিউজ মিডিয়া (বিএনএম) এর কেন্দ্রীয় সম্পাদকীয় ডেস্ক।',
                'bio_en' => 'Central editorial desk of Bangladesh News Media (BNM).',
            ]
        );

        $reporter = User::updateOrCreate(
            ['email' => 'reporter@bangladeshnewsmedia.net'],
            [
                'name' => 'Rafiqul Islam',
                'name_bn' => 'রফিকুল ইসলাম',
                'password' => Hash::make('password'),
                'role' => 'reporter',
                'designation_bn' => 'নিজস্ব প্রতিবেদক',
                'designation_en' => 'Staff Correspondent',
            ]
        );

        $categoriesData = [
            ['name_bn' => 'বাংলাদেশ', 'name_en' => 'Bangladesh', 'slug' => 'bangladesh', 'color' => '#006A4E', 'sort_order' => 1, 'show_in_nav' => true],
            ['name_bn' => 'নারায়ণগঞ্জ', 'name_en' => 'Narayanganj', 'slug' => 'narayanganj', 'color' => '#DC2626', 'sort_order' => 2, 'show_in_nav' => true],
            ['name_bn' => 'রাজনীতি', 'name_en' => 'Politics', 'slug' => 'politics', 'color' => '#006A4E', 'sort_order' => 3, 'show_in_nav' => true],
            ['name_bn' => 'বিশ্ব', 'name_en' => 'World', 'slug' => 'world', 'color' => '#0F766E', 'sort_order' => 4, 'show_in_nav' => true],
            ['name_bn' => 'অর্থনীতি', 'name_en' => 'Business', 'slug' => 'business', 'color' => '#047857', 'sort_order' => 5, 'show_in_nav' => true],
            ['name_bn' => 'জ্ঞান ও ইতিহাস', 'name_en' => 'Knowledge', 'slug' => 'knowledge', 'color' => '#1D4ED8', 'sort_order' => 6, 'show_in_nav' => true],
            ['name_bn' => 'খেলা', 'name_en' => 'Sports', 'slug' => 'sports', 'color' => '#B91C1C', 'sort_order' => 7, 'show_in_nav' => true],
            ['name_bn' => 'বিনোদন', 'name_en' => 'Entertainment', 'slug' => 'entertainment', 'color' => '#9333EA', 'sort_order' => 8, 'show_in_nav' => true],
            ['name_bn' => 'মতামত', 'name_en' => 'Opinion', 'slug' => 'opinion', 'color' => '#DC2626', 'sort_order' => 9, 'show_in_nav' => true],
            ['name_bn' => 'ভিডিও ও রিলস', 'name_en' => 'Video & Reels', 'slug' => 'video', 'color' => '#DC2626', 'sort_order' => 10, 'show_in_nav' => true],
            ['name_bn' => 'প্রযুক্তি', 'name_en' => 'Tech', 'slug' => 'tech', 'color' => '#0369A1', 'sort_order' => 11, 'show_in_nav' => false],
        ];

        $categories = [];
        foreach ($categoriesData as $cat) {
            $categories[$cat['slug']] = Category::updateOrCreate(['slug' => $cat['slug']], $cat);
        }

        $tagsData = [
            ['name_bn' => 'নারায়ণগঞ্জ', 'name_en' => 'Narayanganj', 'slug' => 'narayanganj', 'is_trending' => true],
            ['name_bn' => 'রেলপথ', 'name_en' => 'Railway', 'slug' => 'railway', 'is_trending' => true],
            ['name_bn' => 'প্রযুক্তি', 'name_en' => 'Technology', 'slug' => 'technology', 'is_trending' => true],
            ['name_bn' => 'ক্রিকেট', 'name_en' => 'Cricket', 'slug' => 'cricket', 'is_trending' => true],
            ['name_bn' => 'অর্থনীতি', 'name_en' => 'Economy', 'slug' => 'economy', 'is_trending' => true],
            ['name_bn' => 'ইতিহাস', 'name_en' => 'History', 'slug' => 'history', 'is_trending' => true],
        ];

        $tags = [];
        foreach ($tagsData as $t) {
            $tags[$t['slug']] = Tag::updateOrCreate(['slug' => $t['slug']], $t);
        }

        // Seed bilingual article pairs so the Eng/বাংলা switcher works seamlessly on both homepage and article pages.
        $pairs = [
            [
                'slug_cat' => 'narayanganj',
                'author' => $reporter,
                'type' => 'standard',
                'is_breaking' => true,
                'is_featured' => true,
                'image' => '/images/covers/river-port.svg',
                'minutes_ago' => 18,
                'views_bn' => 1840,
                'views_en' => 620,
                'tags' => ['narayanganj', 'economy'],
                'slot_group' => 'hero_lead',
                'bn' => [
                    'kicker' => 'বিশেষ প্রতিবেদন',
                    'title' => 'শীতলক্ষ্যা তীরে আধুনিক নদী-বন্দর ও গণপরিবহন অবকাঠামো উন্নয়নে নতুন পরিকল্পনা',
                    'subtitle' => 'নারায়ণগঞ্জ শহর ও বন্দর এলাকার যানজট নিরসনে সমন্বিত সড়ক ও নৌ-যোগাযোগ প্রকল্পের খসড়া চূড়ান্ত।',
                    'excerpt' => 'নারায়ণগঞ্জের শিল্পাঞ্চল ও নদী-বন্দর কেন্দ্রিক পণ্য পরিবহন আরও দ্রুত করতে আধুনিক টার্মিনাল ও সংযোগ সড়ক নির্মাণের উদ্যোগ নেওয়া হয়েছে।',
                    'dateline' => 'নারায়ণগঞ্জ',
                    'caption' => 'শীতলক্ষ্যা নদীর পাড়ে বাণিজ্যিক কার্যক্রমের প্রতীকী দৃশ্য। ছবি: বিএনএম',
                    'body' => '<p>নারায়ণগঞ্জ দেশের অন্যতম প্রধান শিল্প ও নদীবন্দর নগরী। প্রতিদিন হাজার হাজার যাত্রী ও বিপুল পরিমাণ শিল্পপণ্য শীতলক্ষ্যা নদীর ঘাট এবং ঢাকা-নারায়ণগঞ্জ মহাসড়ক ব্যবহার করে পরিবহন করা হয়।</p><p>সংশ্লিষ্ট প্রকৌশলীরা জানিয়েছেন, প্রস্তাবিত সমন্বিত প্রকল্পটি বাস্তবায়িত হলে টার্মিনাল এলাকায় যাত্রী ছাউনি, ডিজিটাল টিকিটিং ব্যবস্থা এবং পরিবেশবান্ধব বৈদ্যুতিক শাটল বাস যুক্ত হবে।</p><h3>স্থানীয় ব্যবসায়ীদের প্রত্যাশা</h3><p>ব্যবসায়ী নেতারা মনে করেন, আধুনিক লোডিং-আনলোডিং সুবিধা চালু হলে বস্ত্র, সিমেন্ট ও খাদ্যপণ্য পরিবহন ব্যয় উল্লেখযোগ্য হারে কমে আসবে।</p>',
                ],
                'en' => [
                    'kicker' => 'Special Report',
                    'title' => 'New Masterplan Unveiled for Modern River Port and Transit Upgrades Along Shitalakshya',
                    'subtitle' => 'Draft blueprint finalized to ease congestion across Narayanganj city and industrial cargo corridors.',
                    'excerpt' => 'Authorities have outlined an integrated terminal and connecting-road initiative to speed up passenger and industrial freight movement in Narayanganj.',
                    'dateline' => 'Narayanganj',
                    'caption' => 'Illustrative view of commercial riverfront activity along the Shitalakshya. Photo: BNM',
                    'body' => '<p>Narayanganj remains one of Bangladesh’s most vital industrial and river-port hubs, handling thousands of daily commuters alongside heavy textile and manufacturing freight.</p><p>Project engineers say the proposed upgrade pairs modernized terminal bays with digital ticketing and cleaner feeder transit links to reduce bottlenecks during peak hours.</p><h3>Industry Outlook</h3><p>Local business chambers expect improved cargo turnaround times to cut logistics costs for apparel, cement, and consumer goods suppliers.</p>',
                ],
            ],
            [
                'slug_cat' => 'knowledge',
                'author' => $admin,
                'type' => 'reel',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
                'is_breaking' => false,
                'is_featured' => true,
                'image' => '/images/covers/bengal-rail.svg',
                'minutes_ago' => 45,
                'views_bn' => 2410,
                'views_en' => 890,
                'tags' => ['railway', 'history'],
                'slot_group' => 'video_top',
                'bn' => [
                    'kicker' => 'জ্ঞান ও ইতিহাস • রিলস',
                    'title' => 'একসময় বাংলার মানুষের যাতায়াত ও পণ্য পরিবহনের অন্যতম বড় মাধ্যম হয়ে উঠেছিল রেলপথ',
                    'subtitle' => 'উনিশ শতকের শেষভাগ থেকে ঢাকা-নারায়ণগঞ্জ রেললাইনের ঐতিহাসিক যাত্রা ও অর্থনৈতিক প্রভাব।',
                    'excerpt' => '১৮৮৫ সালে নারায়ণগঞ্জ-ঢাকা-ময়মনসিংহ রেলপথ চালুর মধ্য দিয়ে পূর্ব বাংলার পাট ও বাণিজ্য পরিবহনে বৈপ্লবিক পরিবর্তন আসে।',
                    'dateline' => 'ঢাকা',
                    'caption' => 'বাংলার ঐতিহ্যবাহী রেলপথের আর্কাইভ চিত্র। ছবি: বিএনএম আর্কাইভ',
                    'body' => '<p>একসময় বাংলার মানুষের যাতায়াত ও পণ্য পরিবহনের অন্যতম বড় মাধ্যম হয়ে উঠেছিল রেলপথ। নদীমাতৃক বাংলায় স্টিমারের পাশাপাশি রেল যোগাযোগ গড়ে ওঠার ফলে কৃষি ও শিল্পপণ্য দ্রুত বন্দরনগরীতে পৌঁছাতে শুরু করে।</p><p>বিশেষ করে ১৮৮৫ সালে নারায়ণগঞ্জ থেকে ঢাকা হয়ে ময়মনসিংহ পর্যন্ত রেললাইন চালুর পর পাট ব্যবসা ও শহরকেন্দ্রিক যাতায়াতে নতুন যুগের সূচনা হয়।</p>',
                ],
                'en' => [
                    'kicker' => 'Knowledge & History • Reel',
                    'title' => 'How Railways Became a Lifeblood of Passenger Travel and Trade Across Bengal',
                    'subtitle' => 'Tracing the 1885 Narayanganj–Dhaka rail corridor and its lasting economic transformation.',
                    'excerpt' => 'With the opening of the Narayanganj–Dhaka–Mymensingh rail link in 1885, jute trade and regional mobility across eastern Bengal accelerated dramatically.',
                    'dateline' => 'Dhaka',
                    'caption' => 'Archival illustration of historic Bengal rail transit. Image: BNM Archive',
                    'body' => '<p>Railways transformed overland travel and bulk commerce across Bengal, complementing historic river steamer routes by linking agricultural districts directly to river ports.</p><p>The 1885 Narayanganj–Dhaka rail corridor in particular reshaped the jute economy and commuter life for generations.</p>',
                ],
            ],
            [
                'slug_cat' => 'bangladesh',
                'author' => $reporter,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/dhaka-metro.svg',
                'minutes_ago' => 95,
                'views_bn' => 1530,
                'views_en' => 410,
                'tags' => ['technology'],
                'slot_group' => 'hero_left',
                'bn' => [
                    'kicker' => 'জাতীয়',
                    'title' => 'ডিজিটাল নাগরিক সেবা এক প্ল্যাটফর্মে আনতে জেলা পর্যায়ে নতুন হেল্পডেস্ক চালু',
                    'subtitle' => 'জন্মনিবন্ধন, ভূমি রেকর্ড ও ই-টিন সংক্রান্ত সেবা সহজ করতে সমন্বিত পোর্টাল।',
                    'excerpt' => 'দেশের ৬৪ জেলায় নাগরিক ভোগান্তি কমাতে অনলাইন আবেদন ট্র্যাকিং ও সরাসরি সহায়তা কেন্দ্র সম্প্রসারণ করা হচ্ছে।',
                    'dateline' => 'ঢাকা',
                    'caption' => 'ডিজিটাল সেবা কেন্দ্রের প্রতীকী ছবি। ছবি: বিএনএম',
                    'body' => '<p>নাগরিক সেবা সহজ ও স্বচ্ছ করতে জেলা প্রশাসনের তত্ত্বাবধানে নতুন ডিজিটাল হেল্পডেস্ক কার্যক্রম শুরু হয়েছে। এর মাধ্যমে সাধারণ মানুষ এক কাউন্টার থেকেই বিভিন্ন সনদ ও আবেদনের সর্বশেষ অবস্থা জানতে পারবেন।</p>',
                ],
                'en' => [
                    'kicker' => 'National',
                    'title' => 'District Digital Helpdesks Launched to Unify Citizen Services',
                    'subtitle' => 'Single-window tracking expands for birth registration, land records, and tax certificates.',
                    'excerpt' => 'New district assistance counters aim to cut processing delays with real-time online application tracking across all 64 districts.',
                    'dateline' => 'Dhaka',
                    'caption' => 'Digital citizen service desk illustration. Photo: BNM',
                    'body' => '<p>District administrations have rolled out unified digital helpdesks allowing residents to check real-time application statuses from a single counter.</p>',
                ],
            ],
            [
                'slug_cat' => 'business',
                'author' => $admin,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/economy-chart.svg',
                'minutes_ago' => 140,
                'views_bn' => 980,
                'views_en' => 540,
                'tags' => ['economy'],
                'slot_group' => 'hero_left',
                'bn' => [
                    'kicker' => 'বাণিজ্য বিশ্লেষণ',
                    'title' => 'রপ্তানি আয়ে বৈচিত্র্য আনতে লাইট ইঞ্জিনিয়ারিং ও আইটি খাতে বিশেষ প্রণোদনা',
                    'subtitle' => 'তৈরি পোশাকের পাশাপাশি নতুন উদীয়মান খাতে বিনিয়োগ বাড়ানোর পরামর্শ অর্থনীতিবিদদের।',
                    'excerpt' => 'চলতি অর্থবছরে অপ্রচলিত পণ্যের রপ্তানি বাড়াতে স্বল্প সুদে ঋণ ও প্রশিক্ষণ তহবিল গঠনের প্রস্তাব করা হয়েছে।',
                    'dateline' => 'ঢাকা',
                    'caption' => 'রপ্তানি ও বাণিজ্য প্রবৃদ্ধির প্রতীকী গ্রাফিক্স। ছবি: বিএনএম',
                    'body' => '<p>দেশের রপ্তানি ঝুড়ি সমৃদ্ধ করতে তথ্যপ্রযুক্তি, ওষুধ ও লাইট ইঞ্জিনিয়ারিং খাতে নীতিগত সহায়তা জোরদারের আহ্বান জানিয়েছেন শিল্প উদ্যোক্তারা।</p>',
                ],
                'en' => [
                    'kicker' => 'Market Analysis',
                    'title' => 'Export Diversification Push Targets Light Engineering and IT Services',
                    'subtitle' => 'Economists urge fresh credit lines beyond apparel to sustain export momentum.',
                    'excerpt' => 'Industry leaders propose targeted low-cost financing and skills grants to scale non-traditional exports this fiscal year.',
                    'dateline' => 'Dhaka',
                    'caption' => 'Export growth visualization. Graphic: BNM',
                    'body' => '<p>Entrepreneurs and trade analysts are calling for stronger policy incentives across software exports, pharmaceuticals, and light engineering.</p>',
                ],
            ],
            [
                'slug_cat' => 'sports',
                'author' => $reporter,
                'type' => 'video',
                'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/cricket-match.svg',
                'minutes_ago' => 210,
                'views_bn' => 3120,
                'views_en' => 1290,
                'tags' => ['cricket'],
                'slot_group' => 'hero_sub',
                'bn' => [
                    'kicker' => 'ক্রিকেট • ভিডিও',
                    'title' => 'আসন্ন হোম সিরিজের আগে মিরপুরে তরুণ পেসারদের নিবিড় অনুশীলন ক্যাম্প',
                    'subtitle' => 'গতি ও সুইং নিয়ন্ত্রণে বিশেষজ্ঞ কোচদের তত্ত্বাবধানে দুই সপ্তাহের প্রস্তুতি শুরু।',
                    'excerpt' => 'জাতীয় দলের স্কোয়াডে জায়গা করে নিতে ঘরোয়া লিগের সেরা পারফর্মারদের নিয়ে শুরু হয়েছে বিশেষ পেস বোলিং ক্যাম্প।',
                    'dateline' => 'মিরপুর, ঢাকা',
                    'caption' => 'মিরপুর একাডেমি মাঠে পেসারদের অনুশীলন। ছবি: বিএনএম স্পোর্টস',
                    'body' => '<p>আসন্ন আন্তর্জাতিক হোম সিরিজ সামনে রেখে মিরপুর শেরেবাংলা জাতীয় ক্রিকেট স্টেডিয়ামের একাডেমি মাঠে জোর অনুশীলন শুরু করেছেন তরুণ পেসাররা।</p>',
                ],
                'en' => [
                    'kicker' => 'Cricket • Video',
                    'title' => 'Young Pacers Begin Intensive Conditioning Camp in Mirpur Ahead of Home Series',
                    'subtitle' => 'Two-week pace bowling program focuses on seam control and death-over execution.',
                    'excerpt' => 'Top performers from the domestic circuit have joined a specialized pace camp at Mirpur Academy Ground.',
                    'dateline' => 'Mirpur, Dhaka',
                    'caption' => 'Pace bowlers training at the Mirpur Academy Ground. Photo: BNM Sports',
                    'body' => '<p>Emerging fast bowlers have kicked off an intensive two-week conditioning and skill clinic in Mirpur ahead of the upcoming international calendar.</p>',
                ],
            ],
            [
                'slug_cat' => 'entertainment',
                'author' => $admin,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/culture-stage.svg',
                'minutes_ago' => 280,
                'views_bn' => 1120,
                'views_en' => 330,
                'tags' => ['history'],
                'slot_group' => 'hero_sub',
                'bn' => [
                    'kicker' => 'সংস্কৃতি ও বিনোদন',
                    'title' => 'দেশীয় ওটিটি প্ল্যাটফর্মে বাড়ছে মৌলিক গোয়েন্দা ও ঐতিহাসিক গল্পের চাহিদা',
                    'subtitle' => 'গল্প বলার ধরন ও নির্মাণশৈলীতে নতুন ধারার নির্মাতাদের সাফল্য।',
                    'excerpt' => 'গত এক বছরে দর্শকপ্রিয়তার শীর্ষে থাকা ওয়েব সিরিজগুলোতে স্থানীয় সংস্কৃতি ও ইতিহাসের ছাপ স্পষ্ট।',
                    'dateline' => 'ঢাকা',
                    'caption' => 'শিল্প ও মঞ্চ পরিবেশনার প্রতীকী ছবি। ছবি: বিএনএম',
                    'body' => '<p>বাংলাদেশের ওটিটি অঙ্গনে এখন নির্মাতারা চেনা ছকের বাইরে গিয়ে মৌলিক থ্রিলার ও ঐতিহাসিক আখ্যান নিয়ে কাজ করছেন, যা দেশ-বিদেশের বাংলাভাষী দর্শকদের আকৃষ্ট করছে।</p>',
                ],
                'en' => [
                    'kicker' => 'Culture & Entertainment',
                    'title' => 'Original Mystery and Historical Drama Surge on Bangladeshi OTT Platforms',
                    'subtitle' => 'New-wave directors win audiences with locally rooted storytelling.',
                    'excerpt' => 'Streaming charts over the past year highlight growing viewer appetite for culturally grounded thrillers and period pieces.',
                    'dateline' => 'Dhaka',
                    'caption' => 'Cultural stage showcase illustration. Photo: BNM',
                    'body' => '<p>Local streaming filmmakers are moving beyond formulaic plots toward tightly written mysteries and historical dramas reaching global Bangla-speaking audiences.</p>',
                ],
            ],
            [
                'slug_cat' => 'opinion',
                'author' => $admin,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/opinion-desk.svg',
                'minutes_ago' => 360,
                'views_bn' => 845,
                'views_en' => 290,
                'tags' => ['technology'],
                'slot_group' => 'opinion_rail',
                'bn' => [
                    'kicker' => 'সম্পাদকীয় মতামত',
                    'title' => 'তথ্য যাচাই ও দায়িত্বশীল সাংবাদিকতাই ডিজিটাল যুগের মূল শক্তি',
                    'subtitle' => 'সামাজিক মাধ্যমে গুজব প্রতিরোধে সংবাদমাধ্যমের করণীয় ও পাঠকের ভূমিকা।',
                    'excerpt' => 'দ্রুত সংবাদ পরিবেশনের প্রতিযোগিতায় সত্যতা যাচাইয়ের মানদণ্ড কখনোই আপস করা উচিত নয়।',
                    'dateline' => 'সম্পাদকীয়',
                    'caption' => 'মতামত ডেস্ক। ছবি: বিএনএম',
                    'body' => '<p>ডিজিটাল প্ল্যাটফর্মে মুহূর্তেই যেকোনো তথ্য ছড়িয়ে পড়ে। তাই "সত্যের সন্ধানে" মূলমন্ত্র ধরে প্রতিটি তথ্যের উৎস যাচাই করেই পাঠকের সামনে তুলে ধরা জরুরি।</p>',
                ],
                'en' => [
                    'kicker' => 'Editorial Opinion',
                    'title' => 'Fact-Checking and Accountable Journalism Remain Essential in the Social Era',
                    'subtitle' => 'Balancing breaking speed with verification discipline in digital newsrooms.',
                    'excerpt' => 'In the race for real-time clicks, rigorous source verification remains the foundation of reader trust.',
                    'dateline' => 'Editorial',
                    'caption' => 'BNM Opinion Desk illustration.',
                    'body' => '<p>In an era where unverified claims travel across social feeds within seconds, disciplined verification remains the single greatest differentiator for credible newsrooms.</p>',
                ],
            ],
            [
                'slug_cat' => 'world',
                'author' => $reporter,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/world-summit.svg',
                'minutes_ago' => 420,
                'views_bn' => 760,
                'views_en' => 475,
                'tags' => ['economy'],
                'slot_group' => 'hero_sub',
                'bn' => [
                    'kicker' => 'আন্তর্জাতিক',
                    'title' => 'বৈশ্বিক জলবায়ু অর্থায়নে উন্নয়নশীল দেশগুলোর জন্য সহজ শর্তের দাবি জোরালো',
                    'subtitle' => 'জলবায়ু ঝুঁকি মোকাবিলায় অনুদানভিত্তিক তহবিল বাড়ানোর আহ্বান দক্ষিণ এশিয়ার প্রতিনিধিদের।',
                    'excerpt' => 'আন্তর্জাতিক সম্মেলনে উপকূলীয় অবকাঠামো ও সবুজ জ্বালানি রূপান্তরে সরাসরি সহায়তার দাবি তোলা হয়েছে।',
                    'dateline' => 'আন্তর্জাতিক ডেস্ক',
                    'caption' => 'আন্তর্জাতিক জলবায়ু সম্মেলনের প্রতীকী চিত্র। ছবি: বিএনএম',
                    'body' => '<p>জলবায়ু পরিবর্তনের ঝুঁকিতে থাকা দেশগুলোর জন্য ঋণের বদলে অনুদানভিত্তিক জলবায়ু তহবিল নিশ্চিত করার দাবি আন্তর্জাতিক মঞ্চে আরও জোরালো হচ্ছে।</p>',
                ],
                'en' => [
                    'kicker' => 'International',
                    'title' => 'Developing Nations Press for Grant-Based Climate Finance at Global Forum',
                    'subtitle' => 'South Asian delegates highlight coastal resilience and clean-energy transition needs.',
                    'excerpt' => 'Negotiators called for direct adaptation grants rather than high-interest loans to protect climate-vulnerable economies.',
                    'dateline' => 'World Desk',
                    'caption' => 'Global climate summit illustration. Graphic: BNM',
                    'body' => '<p>Climate-vulnerable countries are pressing international lenders to prioritize grant-driven adaptation finance over new debt burdens.</p>',
                ],
            ],
            [
                'slug_cat' => 'politics',
                'author' => $reporter,
                'type' => 'standard',
                'is_breaking' => false,
                'is_featured' => false,
                'image' => '/images/covers/parliament-dome.svg',
                'minutes_ago' => 500,
                'views_bn' => 1340,
                'views_en' => 380,
                'tags' => ['narayanganj'],
                'slot_group' => 'opinion_rail',
                'bn' => [
                    'kicker' => 'নীতি ও প্রশাসন',
                    'title' => 'স্থানীয় সরকার কাঠামো শক্তিশালী করতে নাগরিক জবাবদিহিতা বাড়ানোর তাগিদ',
                    'subtitle' => 'পৌরসভা ও সিটি করপোরেশন সেবায় স্বচ্ছ বাজেট প্রকাশের সুপারিশ।',
                    'excerpt' => 'উন্নয়ন প্রকল্পের অগ্রগতি অনলাইনে উন্মুক্ত রাখলে জনআস্থা ও সেবার মান উভয়ই বৃদ্ধি পায়।',
                    'dateline' => 'ঢাকা',
                    'caption' => 'স্থানীয় শাসন ও নাগরিক সংলাপের প্রতীকী ছবি। ছবি: বিএনএম',
                    'body' => '<p>সুশাসন বিশেষজ্ঞরা মনে করেন, স্থানীয় সরকার প্রতিষ্ঠানগুলোর আর্থিক স্বচ্ছতা ও ওয়ার্ডভিত্তিক নাগরিক সংলাপ নিয়মিত হলে নগর সেবা দ্রুত উন্নত হয়।</p>',
                ],
                'en' => [
                    'kicker' => 'Policy & Governance',
                    'title' => 'Experts Urge Stronger Local Governance Transparency and Citizen Audits',
                    'subtitle' => 'Open municipal project dashboards recommended to boost public accountability.',
                    'excerpt' => 'Publishing ward-level development spending online strengthens public trust and improves urban service delivery.',
                    'dateline' => 'Dhaka',
                    'caption' => 'Governance and civic dialogue illustration. Photo: BNM',
                    'body' => '<p>Policy researchers note that regular ward-level public hearings and open municipal spending trackers significantly improve service quality.</p>',
                ],
            ],
        ];

        HomepageSlot::query()->delete();

        foreach ($pairs as $index => $pair) {
            $groupId = (string) Str::uuid();
            $publishedAt = now()->subMinutes($pair['minutes_ago']);
            $category = $categories[$pair['slug_cat']];
            $tagIds = collect($pair['tags'])->map(fn ($slug) => $tags[$slug]->id)->all();

            foreach (['bn', 'en'] as $locale) {
                $content = $pair[$locale];
                $shortCode = sprintf('%s%02d%s', $locale, $index + 1, Str::lower(Str::random(4)));

                $article = Article::updateOrCreate(
                    ['translation_group_id' => $groupId, 'locale' => $locale],
                    [
                        'short_code' => $shortCode,
                        'category_id' => $category->id,
                        'author_id' => $pair['author']->id,
                        'kicker' => $content['kicker'],
                        'title' => $content['title'],
                        'subtitle' => $content['subtitle'],
                        'excerpt' => $content['excerpt'],
                        'body' => $content['body'],
                        'featured_image' => $pair['image'],
                        'featured_image_caption' => $content['caption'],
                        'article_type' => $pair['type'],
                        'video_url' => $pair['video_url'] ?? null,
                        'dateline' => $content['dateline'],
                        'status' => 'published',
                        'is_breaking' => $pair['is_breaking'],
                        'is_featured' => $pair['is_featured'],
                        'published_at' => $publishedAt,
                        'views_count' => $locale === 'bn' ? $pair['views_bn'] : $pair['views_en'],
                    ]
                );

                $article->tags()->sync($tagIds);

                if (! empty($pair['slot_group'])) {
                    HomepageSlot::create([
                        'locale' => $locale,
                        'slot_group' => $pair['slot_group'],
                        'article_id' => $article->id,
                        'position' => $index + 1,
                    ]);
                }
            }
        }

        AdPlacement::updateOrCreate(
            ['title' => 'BNM Top Leaderboard Banner'],
            [
                'zone' => 'header_banner',
                'locale' => 'all',
                'type' => 'image',
                'image_path' => '/images/ads/leaderboard-sample.svg',
                'target_url' => 'https://www.facebook.com/bangladeshnewsmediaofficial',
                'is_active' => true,
            ]
        );

        AdPlacement::updateOrCreate(
            ['title' => 'BNM Sidebar 300x250 Sponsor'],
            [
                'zone' => 'sidebar_top',
                'locale' => 'all',
                'type' => 'image',
                'image_path' => '/images/ads/sidebar-300x250.svg',
                'target_url' => 'https://www.youtube.com/@bangladeshnewsmedia',
                'is_active' => true,
            ]
        );
    }
}
