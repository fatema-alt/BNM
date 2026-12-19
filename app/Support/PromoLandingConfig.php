<?php

namespace App\Support;

use App\Models\AiNewsSetting;
use App\Models\BusinessPromoLead;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;

class PromoLandingConfig
{
    public const PAGE_SETTING_KEY = 'promo_landing_page_config';

    public const CALENDAR_SETTING_KEY = 'promo_landing_calendar_config';

    public static function defaultCalendar(): array
    {
        return [
            'enabled' => true,
            // 0=Sun, 1=Mon, 2=Tue, 3=Wed, 4=Thu, 5=Fri, 6=Sat (6 days except Friday)
            'active_days' => [6, 0, 1, 2, 3, 4],
            'time_slots' => ['09:00', '11:00', '13:00', '15:00', '17:00'],
            'booking_window_days' => 30,
            'min_lead_days' => 0,
            'max_bookings_per_slot' => 1,
            'blocked_dates' => [],
        ];
    }

    public static function defaultPage(): array
    {
        return [
            'show_hero' => true,
            'show_package' => true,
            'show_showcase' => true,
            'show_steps' => true,
            'show_faq' => true,
            'showcase_reels' => [
                [
                    'url' => 'https://www.facebook.com/reel/1510115857884716',
                    'tag_bn' => 'লোকাল বিজনেস স্পটলাইট',
                    'tag_en' => 'LOCAL BUSINESS',
                    'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ১',
                    'title_en' => 'Business Promotion Feature — Episode 1',
                    'thumbnail_url' => '',
                ],
                [
                    'url' => 'https://www.facebook.com/reel/2461527587586979',
                    'tag_bn' => 'ব্র্যান্ড স্টোরি রিলস',
                    'tag_en' => 'BRAND STORY',
                    'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ২',
                    'title_en' => 'Business Promotion Feature — Episode 2',
                    'thumbnail_url' => '',
                ],
                [
                    'url' => 'https://www.facebook.com/reel/1539962211382386',
                    'tag_bn' => 'কাস্টমার রিচ ক্যাম্পেইন',
                    'tag_en' => 'CUSTOMER STORY',
                    'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ৩',
                    'title_en' => 'Business Promotion Feature — Episode 3',
                    'thumbnail_url' => '',
                ],
            ],
            'bn' => [
                'hero_badge' => 'বিজনেস প্রমোশন সিরিজ — সম্পূর্ণ ফ্রি',
                'hero_title' => 'আপনার ব্যবসার ফ্রি প্রমোশনাল ভিডিও — তৈরি ও প্রকাশ করবে বাংলাদেশ নিউজ মিডিয়া',
                'hero_subtitle' => 'আমরা উদ্যোক্তা ও ব্যবসায়ীদের গল্প নিয়ে তৈরি করছি বিশেষ প্রমোশনাল কনটেন্ট। কোনো চার্জ ছাড়াই আপনার ব্যবসার ভিডিও তৈরি করে আমাদের ফেসবুক পেজ (৬১K+ ফলোয়ার) ও ইউটিউব চ্যানেলে প্রকাশ করা হবে।',
                'hero_primary_cta' => 'ফ্রি রেজিস্ট্রেশন ও স্লট বুক করুন',
                'hero_secondary_cta' => 'আমাদের তৈরি কনটেন্ট দেখুন',
                'stat_1_value' => '৬১K+',
                'stat_1_label' => 'ফেসবুক ফলোয়ার',
                'stat_2_value' => '০ টাকা',
                'stat_2_label' => 'প্রোডাকশন ফি',
                'stat_3_value' => '২ মিনিট',
                'stat_3_label' => 'বুকিং সময়',
                'package_eyebrow' => 'আপনি যা পাচ্ছেন',
                'package_title' => 'ফ্রি বিজনেস ফিচার প্যাকেজ',
                'package_badge' => 'সীমিত স্লট',
                'package_items' => [
                    ['title' => 'ডেডিকেটেড প্রমোশনাল রিল ও ভিডিও', 'desc' => 'আপনার পণ্য, সেবা ও ব্যবসার মূল গল্প তুলে ধরে আকর্ষণীয় এডিটিং'],
                    ['title' => 'ফেসবুক ও ইউটিউবে অফিশিয়াল পাবলিকেশন', 'desc' => 'সরাসরি আমাদের ৬১K+ ফলোয়ারের পেজ ও ইউটিউব চ্যানেলে প্রচার'],
                    ['title' => 'আপনার পেজ ও যোগাযোগের তথ্য যুক্ত থাকবে', 'desc' => 'ভিডিও ক্যাপশন ও কমেন্টে আপনার ব্যবসার ঠিকানা, ফোন ও পেজ লিংক'],
                ],
                'showcase_eyebrow' => 'আমাদের কাজ দেখুন',
                'showcase_title' => 'এখন পর্যন্ত তৈরি করা বিজনেস প্রমোশন কনটেন্ট',
                'showcase_subtitle' => 'নিচের ভিডিওগুলো দেখুন—এভাবেই আমরা বিভিন্ন প্রতিষ্ঠানের গল্প দর্শকদের সামনে তুলে ধরছি। প্লে বাটনে ক্লিক করে সরাসরি দেখুন।',
                'steps_eyebrow' => 'কিভাবে কাজ করে',
                'steps_title' => 'মাত্র ৩ ধাপে আপনার ব্যবসার প্রমোশনাল ভিডিও',
                'steps' => [
                    ['title' => 'তথ্য ও সময় নির্বাচন করুন', 'desc' => 'নিচের ফর্মে আপনার ব্যবসার তথ্য দিন এবং পছন্দের তারিখ ও সময় বুক করুন।'],
                    ['title' => 'রিভিউ ও কনটেন্ট প্ল্যানিং', 'desc' => 'আমাদের টিম আপনার বুক করা সময়ে কল বা হোয়াটসঅ্যাপে যোগাযোগ করে শুটিং চূড়ান্ত করবে।'],
                    ['title' => 'ফেসবুক ও ইউটিউবে প্রকাশ', 'desc' => 'প্রফেশনাল এডিটিং শেষে ভিডিওটি বাংলাদেশ নিউজ মিডিয়ার ফেসবুক ও ইউটিউবে প্রকাশ করা হবে।'],
                ],
                'form_eyebrow' => 'রেজিস্ট্রেশন ও স্লট বুকিং',
                'form_title' => 'আপনার ব্যবসা নিবন্ধন ও সময় বুক করুন',
                'form_subtitle' => 'সঠিক তথ্য এবং আপনার সুবিধাজনক তারিখ ও সময় নির্বাচন করুন। আমাদের টিম সেই অনুযায়ী আপনার সাথে যোগাযোগ করবে।',
                'calendar_heading' => 'পছন্দের তারিখ ও সময় নির্বাচন করুন',
                'calendar_subheading' => 'শুক্রবার ব্যতীত সপ্তাহের ৬ দিন (শনি–বৃহস্পতি) স্লট বুক করা যাবে।',
                'submit_button' => 'রেজিস্ট্রেশন ও স্লট বুকিং সম্পন্ন করুন',
                'faqs' => [
                    ['q' => 'এটি কি সত্যিই ফ্রি?', 'a' => 'হ্যাঁ, আমাদের বিজনেস প্রমোশন সিরিজের আওতায় নির্বাচিত ব্যবসার জন্য কনটেন্ট তৈরি ও প্রকাশ সম্পূর্ণ ফ্রি।'],
                    ['q' => 'ঢাকার বাইরের ব্যবসা কি আবেদন করতে পারবে?', 'a' => 'অবশ্যই। সারাদেশের যেকোনো জেলা বা অনলাইন ভিত্তিক ব্যবসাও রেজিস্ট্রেশন ও স্লট বুক করতে পারবেন।'],
                ],
            ],
            'en' => [
                'hero_badge' => 'Business Promotion Series — Free Registration',
                'hero_title' => 'Free promotional video for your business, produced and published by Bangladesh News Media',
                'hero_subtitle' => 'We produce short, high-impact promotional stories for Bangladeshi business owners at zero production cost and publish them across our Facebook (61K+ followers) and YouTube channels.',
                'hero_primary_cta' => 'Register & Book a Slot',
                'hero_secondary_cta' => 'Watch Our Work',
                'stat_1_value' => '61K+',
                'stat_1_label' => 'Facebook followers',
                'stat_2_value' => '৳0',
                'stat_2_label' => 'Production cost',
                'stat_3_value' => '2 min',
                'stat_3_label' => 'Booking time',
                'package_eyebrow' => 'What your business gets',
                'package_title' => 'Free Business Feature Package',
                'package_badge' => 'Limited slots',
                'package_items' => [
                    ['title' => 'Dedicated promotional reel & story', 'desc' => 'Story-driven editing highlighting your products, service, and brand trust'],
                    ['title' => 'Published on Facebook & YouTube', 'desc' => 'Distributed to our 61K+ Facebook audience and YouTube subscribers'],
                    ['title' => 'Direct business tag & contact callout', 'desc' => 'Your shop location, phone number, and page link featured in captions'],
                ],
                'showcase_eyebrow' => 'Our Portfolio',
                'showcase_title' => 'Business promotion contents we have made so far',
                'showcase_subtitle' => 'Watch how we spotlight local businesses across Facebook Reels and YouTube. Click play on any episode below.',
                'steps_eyebrow' => 'How it works',
                'steps_title' => 'From booking to published feature in 3 steps',
                'steps' => [
                    ['title' => 'Register & pick a date/time', 'desc' => 'Fill out your business details below and reserve your preferred consultation or shoot slot.'],
                    ['title' => 'Editorial review & scheduling', 'desc' => 'Our team reaches out at your booked slot via phone or WhatsApp to finalize the shoot.'],
                    ['title' => 'Published across our channels', 'desc' => 'Once edited, your feature is published on Bangladesh News Media Facebook and YouTube.'],
                ],
                'form_eyebrow' => 'Registration & Booking',
                'form_title' => 'Register your business & book a slot',
                'form_subtitle' => 'Provide your business details and choose a date and time that works for you.',
                'calendar_heading' => 'Select your preferred date & time',
                'calendar_subheading' => 'Available 6 days a week (Saturday–Thursday, closed Friday).',
                'submit_button' => 'Complete Registration & Book Slot',
                'faqs' => [
                    ['q' => 'Is this really free?', 'a' => 'Yes. Under our Business Promotion Series, production and publishing on our channels are completely free for selected businesses.'],
                    ['q' => 'Can businesses outside Dhaka apply?', 'a' => 'Yes. Businesses from any district in Bangladesh as well as online-first brands can register and book a slot.'],
                ],
            ],
        ];
    }

    public static function calendar(): array
    {
        $defaults = self::defaultCalendar();
        if (! Schema::hasTable('ai_news_settings')) {
            return $defaults;
        }

        $raw = AiNewsSetting::getValue(self::CALENDAR_SETTING_KEY);
        if (! is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        return array_replace_recursive($defaults, $decoded);
    }

    public static function page(): array
    {
        $defaults = self::defaultPage();
        if (! Schema::hasTable('ai_news_settings')) {
            return $defaults;
        }

        $raw = AiNewsSetting::getValue(self::PAGE_SETTING_KEY);
        if (! is_string($raw) || trim($raw) === '') {
            return $defaults;
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return $defaults;
        }

        // Preserve exact saved showcase_reels list when present instead of merging with defaults
        $merged = array_replace_recursive($defaults, $decoded);
        if (array_key_exists('showcase_reels', $decoded) && is_array($decoded['showcase_reels'])) {
            $merged['showcase_reels'] = $decoded['showcase_reels'];
        }

        return $merged;
    }

    /**
     * Build normalized showcase reels from admin settings.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    public static function showcaseReels(): \Illuminate\Support\Collection
    {
        $page = self::page();
        $items = $page['showcase_reels'] ?? self::defaultPage()['showcase_reels'];

        return collect($items)
            ->filter(fn ($item) => is_array($item) && filled($item['url'] ?? null))
            ->values()
            ->map(function (array $item, int $index) {
                $url = trim((string) $item['url']);
                $lower = strtolower($url);
                $platform = str_contains($lower, 'youtube.com') || str_contains($lower, 'youtu.be')
                    ? 'youtube'
                    : (str_contains($lower, 'tiktok.com') ? 'tiktok' : 'facebook');

                $embedUrl = null;
                if ($platform === 'facebook') {
                    $embedUrl = 'https://www.facebook.com/plugins/video.php?href=' . urlencode($url) . '&show_text=false&width=360';
                } elseif ($platform === 'youtube' && preg_match('~(?:youtube\.com/(?:watch\?v=|shorts/|embed/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $m)) {
                    $embedUrl = 'https://www.youtube.com/embed/' . $m[1];
                }

                return [
                    'id' => 'reel-' . ($index + 1),
                    'platform' => $platform,
                    'url' => $url,
                    'embed_url' => $embedUrl,
                    'tag_bn' => trim((string) ($item['tag_bn'] ?? '')) ?: 'বিজনেস ফিচার',
                    'tag_en' => trim((string) ($item['tag_en'] ?? '')) ?: 'BUSINESS FEATURE',
                    'title_bn' => trim((string) ($item['title_bn'] ?? '')) ?: ('বিজনেস প্রমোশন ফিচার — পর্ব ' . ($index + 1)),
                    'title_en' => trim((string) ($item['title_en'] ?? '')) ?: ('Business Promotion Feature — Episode ' . ($index + 1)),
                    'thumbnail_url' => filled($item['thumbnail_url'] ?? null) ? trim((string) $item['thumbnail_url']) : null,
                ];
            });
    }

    /**
     * Build availability map for the booking window:
     * returns ['dates' => [...], 'slots_by_date' => ['YYYY-MM-DD' => ['09:00', ...]]]
     */
    public static function availability(?Carbon $from = null): array
    {
        $cal = self::calendar();
        $tz = config('app.timezone', 'Asia/Dhaka') ?: 'Asia/Dhaka';
        $now = ($from ? $from->copy() : Carbon::now($tz))->timezone($tz);
        $startDate = $now->copy()->startOfDay()->addDays(max(0, (int) $cal['min_lead_days']));
        $windowDays = max(1, min(90, (int) $cal['booking_window_days']));
        $endDate = $startDate->copy()->addDays($windowDays - 1);

        $activeDays = array_map('intval', $cal['active_days'] ?? []);
        $blockedDates = array_flip(array_filter(array_map('trim', $cal['blocked_dates'] ?? [])));
        $configuredSlots = array_values(array_unique(array_filter(array_map('trim', $cal['time_slots'] ?? []))));
        sort($configuredSlots);
        $maxPerSlot = max(1, (int) ($cal['max_bookings_per_slot'] ?? 1));

        // Fetch existing active bookings in window
        $bookedCounts = [];
        if (Schema::hasTable('business_promo_leads')) {
            $rows = BusinessPromoLead::query()
                ->selectRaw('booked_date, booked_time, COUNT(*) as total')
                ->whereNotNull('booked_date')
                ->whereNotNull('booked_time')
                ->where('status', '!=', 'declined')
                ->whereBetween('booked_date', [$startDate->toDateString(), $endDate->toDateString()])
                ->groupBy('booked_date', 'booked_time')
                ->get();

            foreach ($rows as $row) {
                $dateKey = $row->booked_date instanceof Carbon
                    ? $row->booked_date->toDateString()
                    : substr((string) $row->booked_date, 0, 10);
                $bookedCounts[$dateKey][$row->booked_time] = (int) $row->total;
            }
        }

        $slotsByDate = [];
        $cursor = $startDate->copy();
        while ($cursor->lte($endDate)) {
            $dateStr = $cursor->toDateString();
            $dow = (int) $cursor->dayOfWeek;

            if (in_array($dow, $activeDays, true) && ! isset($blockedDates[$dateStr])) {
                $available = [];
                foreach ($configuredSlots as $slot) {
                    // If booking for today, skip slots that have already passed
                    if ($cursor->isSameDay($now)) {
                        $slotTime = Carbon::parse($dateStr . ' ' . $slot, $tz);
                        if ($slotTime->lte($now->copy()->addMinutes(30))) {
                            continue;
                        }
                    }

                    $taken = $bookedCounts[$dateStr][$slot] ?? 0;
                    if ($taken < $maxPerSlot) {
                        $available[] = $slot;
                    }
                }

                if ($available !== []) {
                    $slotsByDate[$dateStr] = $available;
                }
            }

            $cursor->addDay();
        }

        return [
            'enabled' => (bool) ($cal['enabled'] ?? true),
            'active_days' => $activeDays,
            'configured_slots' => $configuredSlots,
            'start_date' => $startDate->toDateString(),
            'end_date' => $endDate->toDateString(),
            'slots_by_date' => $slotsByDate,
        ];
    }

    public static function formatTimeSlot(string $slot, string $locale = 'bn'): string
    {
        try {
            $formatted = Carbon::createFromFormat('H:i', $slot)->format('g:i A');
        } catch (\Throwable) {
            $formatted = $slot;
        }

        if ($locale === 'bn') {
            $formatted = str_replace(['AM', 'PM'], ['সকাল', 'দুপুর/বিকাল'], $formatted);
            // More natural Bangla time labels
            $hour = (int) substr($slot, 0, 2);
            $period = match (true) {
                $hour < 12 => 'সকাল',
                $hour < 16 => 'দুপুর',
                $hour < 18 => 'বিকাল',
                default => 'সন্ধ্যা',
            };
            $timeOnly = Carbon::createFromFormat('H:i', $slot)->format('g:i');

            return $period . ' ' . BanglaHelper::digits($timeOnly);
        }

        return $formatted;
    }
}
