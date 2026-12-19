<?php

namespace App\Http\Controllers;

use App\Models\BusinessPromoLead;
use App\Models\Category;
use App\Models\VideoReel;
use App\Support\PromoLandingConfig;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BusinessPromoController extends Controller
{
    public function show(Request $request): View
    {
        $locale = $request->is('en', 'en/*') ? 'en' : 'bn';

        $defaultReels = collect([
            [
                'id' => '1510115857884716',
                'platform' => 'facebook',
                'url' => 'https://www.facebook.com/reel/1510115857884716',
                'embed_url' => 'https://www.facebook.com/plugins/video.php?href=' . urlencode('https://www.facebook.com/reel/1510115857884716') . '&show_text=false&width=360',
                'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ১',
                'title_en' => 'Business Promotion Feature — Episode 1',
                'tag_bn' => 'লোকাল বিজনেস স্পটলাইট',
                'tag_en' => 'Local Business Spotlight',
            ],
            [
                'id' => '2461527587586979',
                'platform' => 'facebook',
                'url' => 'https://www.facebook.com/reel/2461527587586979',
                'embed_url' => 'https://www.facebook.com/plugins/video.php?href=' . urlencode('https://www.facebook.com/reel/2461527587586979') . '&show_text=false&width=360',
                'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ২',
                'title_en' => 'Business Promotion Feature — Episode 2',
                'tag_bn' => 'ব্র্যান্ড স্টোরি রিলস',
                'tag_en' => 'Brand Story Reel',
            ],
            [
                'id' => '1539962211382386',
                'platform' => 'facebook',
                'url' => 'https://www.facebook.com/reel/1539962211382386',
                'embed_url' => 'https://www.facebook.com/plugins/video.php?href=' . urlencode('https://www.facebook.com/reel/1539962211382386') . '&show_text=false&width=360',
                'title_bn' => 'বিজনেস প্রমোশন ফিচার — পর্ব ৩',
                'title_en' => 'Business Promotion Feature — Episode 3',
                'tag_bn' => 'কাস্টমার রিচ ক্যাম্পেইন',
                'tag_en' => 'Customer Reach Campaign',
            ],
        ]);

        if (Schema::hasTable('video_reels')) {
            $cmsReels = VideoReel::query()
                ->where('locale', $locale)
                ->orderBy('sort_order')
                ->limit(6)
                ->get()
                ->map(function (VideoReel $reel) use ($locale) {
                    return [
                        'id' => 'cms-' . $reel->id,
                        'platform' => $reel->platform,
                        'url' => $reel->url,
                        'embed_url' => $reel->platform === 'facebook'
                            ? 'https://www.facebook.com/plugins/video.php?href=' . urlencode($reel->url) . '&show_text=false&width=360'
                            : null,
                        'title_bn' => $reel->title,
                        'title_en' => $reel->title,
                        'tag_bn' => $locale === 'bn' ? 'প্রকাশিত কনটেন্ট' : 'Published Feature',
                        'tag_en' => 'Published Feature',
                        'thumbnail_url' => $reel->thumbnail_url,
                    ];
                });

            $existingUrls = $defaultReels->pluck('url')->all();
            $extraReels = $cmsReels->reject(fn (array $item) => in_array($item['url'], $existingUrls, true));
            $showcaseReels = $defaultReels->concat($extraReels)->take(6);
        } else {
            $showcaseReels = $defaultReels;
        }

        $navCategories = Schema::hasTable('categories')
            ? Category::where('is_active', true)->where('show_in_nav', true)->orderBy('sort_order')->get()
            : collect();
        $allCategories = Schema::hasTable('categories')
            ? Category::where('is_active', true)->orderBy('sort_order')->get()
            : collect();

        $pageConfig = PromoLandingConfig::page();
        $availability = PromoLandingConfig::availability();

        return view('portal.promote', [
            'locale' => $locale,
            'switchUrl' => $locale === 'bn' ? route('en.promote') : route('bn.promote'),
            'showcaseReels' => $showcaseReels,
            'navCategories' => $navCategories,
            'allCategories' => $allCategories,
            'pageConfig' => $pageConfig,
            'pageCopy' => $pageConfig[$locale] ?? $pageConfig['bn'],
            'availability' => $availability,
        ]);
    }

    public function availability(): JsonResponse
    {
        return response()->json(PromoLandingConfig::availability());
    }

    public function register(Request $request): RedirectResponse
    {
        $locale = $request->input('locale') === 'en' ? 'en' : 'bn';
        $redirectTarget = ($locale === 'en' ? route('en.promote') : route('bn.promote')) . '#register';

        // Silent honeypot for bots
        if (filled($request->input('company_fax'))) {
            return redirect()->to($redirectTarget)->with('promo_registered', true);
        }

        $cal = PromoLandingConfig::calendar();
        $calendarEnabled = (bool) ($cal['enabled'] ?? true);

        $rules = [
            'owner_name' => ['required', 'string', 'min:2', 'max:120'],
            'business_name' => ['required', 'string', 'min:2', 'max:160'],
            'phone' => ['required', 'string', 'min:7', 'max:32'],
            'whatsapp_number' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:160'],
            'business_category' => ['required', 'string', 'max:80'],
            'district_city' => ['required', 'string', 'max:80'],
            'monthly_revenue_range' => ['nullable', 'string', 'max:60'],
            'facebook_page_url' => ['nullable', 'url', 'max:500'],
            'website_url' => ['nullable', 'url', 'max:500'],
            'promotion_goal' => ['nullable', 'string', 'max:80'],
            'business_story' => ['nullable', 'string', 'max:2000'],
            'consent_marketing' => ['accepted'],
            'booked_date' => [$calendarEnabled ? 'required' : 'nullable', 'date_format:Y-m-d'],
            'booked_time' => [$calendarEnabled ? 'required' : 'nullable', 'string', 'max:10'],
            'utm_source' => ['nullable', 'string', 'max:120'],
            'utm_medium' => ['nullable', 'string', 'max:120'],
            'utm_campaign' => ['nullable', 'string', 'max:160'],
            'utm_content' => ['nullable', 'string', 'max:160'],
            'utm_term' => ['nullable', 'string', 'max:160'],
            'fbclid' => ['nullable', 'string', 'max:255'],
            'gclid' => ['nullable', 'string', 'max:255'],
            'referrer_url' => ['nullable', 'string', 'max:500'],
            'landing_url' => ['nullable', 'string', 'max:500'],
        ];

        $validated = $request->validate($rules);

        $lead = DB::transaction(function () use ($validated, $calendarEnabled, $cal, $locale, $request): BusinessPromoLead {
            $bookedDate = $validated['booked_date'] ?? null;
            $bookedTime = $validated['booked_time'] ?? null;

            if ($calendarEnabled) {
                $availability = PromoLandingConfig::availability();
                $allowedSlots = $availability['slots_by_date'][$bookedDate] ?? [];

                if (! in_array($bookedTime, $allowedSlots, true)) {
                    throw ValidationException::withMessages([
                        'booked_time' => $locale === 'bn'
                            ? 'দুঃখিত, নির্বাচিত তারিখ বা সময়টি আর খালি নেই। অনুগ্রহ করে অন্য একটি সময় নির্বাচন করুন।'
                            : 'Sorry, the selected date or time slot is no longer available. Please choose another slot.',
                    ]);
                }

                $maxPerSlot = max(1, (int) ($cal['max_bookings_per_slot'] ?? 1));
                $takenCount = BusinessPromoLead::query()
                    ->whereDate('booked_date', $bookedDate)
                    ->where('booked_time', $bookedTime)
                    ->where('status', '!=', 'declined')
                    ->lockForUpdate()
                    ->count();

                if ($takenCount >= $maxPerSlot) {
                    throw ValidationException::withMessages([
                        'booked_time' => $locale === 'bn'
                            ? 'দুঃখিত, এই সময়টি ইতিমধ্যে বুক হয়ে গেছে। অনুগ্রহ করে অন্য একটি সময় বেছে নিন।'
                            : 'This time slot was just booked by another business. Please pick another available time.',
                    ]);
                }
            }

            return BusinessPromoLead::create([
                'owner_name' => trim($validated['owner_name']),
                'business_name' => trim($validated['business_name']),
                'phone' => trim($validated['phone']),
                'whatsapp_number' => filled($validated['whatsapp_number'] ?? null) ? trim($validated['whatsapp_number']) : trim($validated['phone']),
                'email' => filled($validated['email'] ?? null) ? strtolower(trim($validated['email'])) : null,
                'business_category' => $validated['business_category'],
                'district_city' => $validated['district_city'],
                'monthly_revenue_range' => $validated['monthly_revenue_range'] ?? null,
                'facebook_page_url' => $validated['facebook_page_url'] ?? null,
                'website_url' => $validated['website_url'] ?? null,
                'promotion_goal' => $validated['promotion_goal'] ?? null,
                'business_story' => $validated['business_story'] ?? null,
                'consent_marketing' => true,
                'booked_date' => $bookedDate,
                'booked_time' => $bookedTime,
                'locale' => $locale,
                'utm_source' => $validated['utm_source'] ?? null,
                'utm_medium' => $validated['utm_medium'] ?? null,
                'utm_campaign' => $validated['utm_campaign'] ?? null,
                'utm_content' => $validated['utm_content'] ?? null,
                'utm_term' => $validated['utm_term'] ?? null,
                'fbclid' => $validated['fbclid'] ?? null,
                'gclid' => $validated['gclid'] ?? null,
                'referrer_url' => $validated['referrer_url'] ?? $request->headers->get('referer'),
                'landing_url' => $validated['landing_url'] ?? url()->previous(),
                'ip_address' => $request->ip(),
                'user_agent' => substr((string) $request->userAgent(), 0, 500),
                'status' => 'new',
            ]);
        });

        $formattedSlot = ($lead->booked_date && $lead->booked_time)
            ? Carbon::parse($lead->booked_date)->format('d M Y') . ' — ' . PromoLandingConfig::formatTimeSlot($lead->booked_time, $locale)
            : null;

        return redirect()
            ->to($redirectTarget)
            ->with('promo_registered', true)
            ->with('promo_lead_id', $lead->id)
            ->with('promo_business_name', $lead->business_name)
            ->with('promo_booked_slot', $formattedSlot);
    }
}
