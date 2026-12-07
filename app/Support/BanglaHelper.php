<?php

namespace App\Support;

use Carbon\CarbonInterface;

class BanglaHelper
{
    private const EN_DIGITS = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
    private const BN_DIGITS = ['০', '১', '২', '৩', '৪', '৫', '৬', '৭', '৮', '৯'];

    private const BN_MONTHS = [
        1 => 'জানুয়ারি',
        2 => 'ফেব্রুয়ারি',
        3 => 'মার্চ',
        4 => 'এপ্রিল',
        5 => 'মে',
        6 => 'জুন',
        7 => 'জুলাই',
        8 => 'আগস্ট',
        9 => 'সেপ্টেম্বর',
        10 => 'অক্টোবর',
        11 => 'নভেম্বর',
        12 => 'ডিসেম্বর',
    ];

    private const BN_DAYS = [
        'Saturday' => 'শনিবার',
        'Sunday' => 'রবিবার',
        'Monday' => 'সোমবার',
        'Tuesday' => 'মঙ্গলবার',
        'Wednesday' => 'বুধবার',
        'Thursday' => 'বৃহস্পতিবার',
        'Friday' => 'শুক্রবার',
    ];

    public static function digits(int|string $value): string
    {
        return str_replace(self::EN_DIGITS, self::BN_DIGITS, (string) $value);
    }

    public static function formatDateTime(?CarbonInterface $date, string $locale = 'bn'): string
    {
        if (! $date) {
            return '';
        }

        $local = $date->copy()->timezone('Asia/Dhaka');

        if ($locale === 'en') {
            return $local->format('d M Y, H:i');
        }

        $day = self::digits($local->format('d'));
        $month = self::BN_MONTHS[(int) $local->format('n')] ?? '';
        $year = self::digits($local->format('Y'));
        $time = self::digits($local->format('H:i'));

        return "{$day} {$month} {$year}, {$time}";
    }

    public static function headerDate(string $locale = 'bn'): string
    {
        $now = now()->timezone('Asia/Dhaka');

        if ($locale === 'en') {
            return $now->format('l, d F Y');
        }

        $dayName = self::BN_DAYS[$now->format('l')] ?? '';
        $day = self::digits($now->format('d'));
        $month = self::BN_MONTHS[(int) $now->format('n')] ?? '';
        $year = self::digits($now->format('Y'));

        return "{$dayName}, {$day} {$month} {$year}";
    }

    public static function relativeTime(?CarbonInterface $date, string $locale = 'bn'): string
    {
        if (! $date) {
            return '';
        }

        if ($locale === 'en') {
            return $date->diffForHumans();
        }

        $diffSeconds = max(0, now()->diffInSeconds($date, false) * -1);
        if ($date->isFuture()) {
            return self::formatDateTime($date, 'bn');
        }

        if ($diffSeconds < 60) {
            return 'এইমাত্র';
        }

        $minutes = intdiv($diffSeconds, 60);
        if ($minutes < 60) {
            return self::digits($minutes) . ' মিনিট আগে';
        }

        $hours = intdiv($minutes, 60);
        if ($hours < 24) {
            return self::digits($hours) . ' ঘণ্টা আগে';
        }

        $days = intdiv($hours, 24);
        if ($days <= 7) {
            return self::digits($days) . ' দিন আগে';
        }

        return self::formatDateTime($date, 'bn');
    }
}
