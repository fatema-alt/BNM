<?php

namespace App\Services\AiNewsroom;

use App\Models\AiNewsSource;

class SportsNewsFilter
{
    /** @var array<int, string> */
    private const ENGLISH_KEYWORDS = [
        'cricket', 'football', 'soccer', 'fifa', 'uefa', 'ipl', 'bpl', 'psl', 'bbl', 'cpl',
        't20', 'odi', 'test match', 'world cup', 'champions league', 'premier league', 'la liga',
        'bundesliga', 'serie a', 'ligue 1', 'europa league', 'nba', 'wnba', 'nfl', 'nhl', 'mlb',
        'tennis', 'wimbledon', 'us open', 'french open', 'australian open', 'badminton', 'olympics',
        'paralympics', 'athletics', 'hockey', 'chess', 'golf', 'formula 1', 'f1 ', 'motogp', 'ufc',
        'boxing', 'wrestling', 'kabaddi', 'swimming', 'archery', 'shooting', 'snooker', 'rugby',
        'wicket', 'wickets', 'innings', 'century', 'half-century', 'hat-trick', 'bowled', 'batsman',
        'batter', 'bowler', 'all-rounder', 'allrounder', 'striker', 'goalkeeper', 'midfielder',
        'defender', 'penalty', 'offside', 'red card', 'yellow card', 'tournament', 'championship',
        'stadium', 'coach', 'captain', 'referee', 'umpire', 'scoreboard', 'playoff', 'playoffs',
        'semifinal', 'semi-final', 'quarterfinal', 'quarter-final', 'grand slam', 'medalist',
        'bcb', 'bff', 'icc', 'shakib', 'tamim', 'litton', 'liton', 'mushfiq', 'mahmudullah',
        'taskin', 'mustafiz', 'miraz', 'shanto', 'messi', 'ronaldo', 'mbappe', 'haaland', 'neymar',
        'kohli', 'rohit', 'bumrah', 'babar', 'djokovic', 'alcaraz', 'sinner', 'nadal', 'verstappen',
    ];

    /** @var array<int, string> */
    private const BANGLA_KEYWORDS = [
        'খেলা', 'খেলাধুলা', 'ক্রীড়া', 'ক্রিকেট', 'ফুটবল', 'বিপিএল', 'আইপিএল', 'পিএসএল',
        'টি-টোয়েন্টি', 'টি-২০', 'টি২০', 'ওয়ানডে', 'টেস্ট ম্যাচ', 'বিশ্বকাপ', 'এশিয়া কাপ',
        'চ্যাম্পিয়ন্স লিগ', 'চ্যাম্পিয়নস লিগ', 'প্রিমিয়ার লিগ', 'লা লিগা', 'বুন্দেসলিগা',
        'ব্যাডমিন্টন', 'হকি', 'টেনিস', 'অলিম্পিক', 'দাবা', 'গলফ', 'বক্সিং', 'কুস্তি', 'কাবাডি',
        'আর্চারি', 'সাঁতার', 'রাগবি', 'উইকেট', 'ইনিংস', 'সেঞ্চুরি', 'শতক', 'অর্ধশতক', 'হাফসেঞ্চুরি',
        'হ্যাটট্রিক', 'বোলার', 'ব্যাটার', 'ব্যাটসম্যান', 'অলরাউন্ডার', 'গোলরক্ষক', 'স্ট্রাইকার',
        'পেনাল্টি', 'লাল কার্ড', 'হলুদ কার্ড', 'টুর্নামেন্ট', 'চ্যাম্পিয়নশিপ', 'স্টেডিয়াম', 'ম্যাচ',
        'কোচ', 'অধিনায়ক', 'আম্পায়ার', 'রেফারি', 'প্লে-অফ', 'সেমিফাইনাল', 'কোয়ার্টার ফাইনাল',
        'বিসিবি', 'বাফুফে', 'আইসিসি', 'ফিফা', 'উয়েফা', 'সাকিব', 'তামিম', 'লিটন', 'মুশফিক',
        'মাহমুদউল্লাহ', 'তাসকিন', 'মুস্তাফিজ', 'মিরাজ', 'শান্ত', 'মেসি', 'রোনালদো', 'এমবাপ্পে',
        'হালান্ড', 'নেইমার', 'কোহলি', 'রোহিত', 'বাবর', 'টাইগার', 'টাইগার্স', 'জামাল ভূঁইয়া',
    ];

    /**
     * Determine whether a parsed feed item or source article is sports news.
     *
     * @param  array<string, mixed>  $item
     */
    public function isSports(array $item, ?AiNewsSource $source = null): bool
    {
        $metadata = is_array($item['metadata'] ?? null) ? $item['metadata'] : [];
        $category = mb_strtolower((string) ($metadata['category'] ?? ''));

        if ($category !== '' && preg_match('/\b(sport|sports|cricket|football|soccer|tennis|athletics)\b|খেলা|ক্রীড়া/u', $category)) {
            return true;
        }

        $url = mb_strtolower((string) ($item['canonical_url'] ?? $item['source_url'] ?? ''));
        if ($url !== '' && preg_match('#/(sport|sports|cricket|football|soccer|tennis|khela)(/|\?|$)#i', $url)) {
            return true;
        }

        if ($source && str_contains(mb_strtolower((string) ($source->api_endpoint ?? $source->feed_url ?? '')), 'category=sports')) {
            // Even when API filters by sports, reject obvious non-sports if category explicitly says politics/business/crime
            if ($category !== '' && ! str_contains($category, 'sport') && ! str_contains($category, 'top')) {
                return false;
            }

            return true;
        }

        $haystack = mb_strtolower(trim(
            ((string) ($item['original_headline'] ?? '')) . ' ' .
            ((string) ($item['permitted_excerpt'] ?? '')) . ' ' .
            ((string) ($metadata['content'] ?? ''))
        ));

        if ($haystack === '') {
            return false;
        }

        foreach (self::BANGLA_KEYWORDS as $kw) {
            if (str_contains($haystack, $kw)) {
                return true;
            }
        }

        foreach (self::ENGLISH_KEYWORDS as $kw) {
            if (preg_match('/\b' . preg_quote(trim($kw), '/') . '\b/u', $haystack)) {
                return true;
            }
        }

        return false;
    }
}
