<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Request $request, string $pageKey): View
    {
        $locale = $request->is('en', 'en/*') ? 'en' : 'bn';

        $pages = [
            'about' => [
                'bn_route' => 'bn.pages.about',
                'en_route' => 'en.pages.about',
                'title_bn' => 'আমাদের সম্পর্কে',
                'title_en' => 'About Us',
            ],
            'contact' => [
                'bn_route' => 'bn.pages.contact',
                'en_route' => 'en.pages.contact',
                'title_bn' => 'যোগাযোগ',
                'title_en' => 'Contact Us',
            ],
            'privacy' => [
                'bn_route' => 'bn.pages.privacy',
                'en_route' => 'en.pages.privacy',
                'title_bn' => 'গোপনীয়তা নীতি',
                'title_en' => 'Privacy Policy',
            ],
            'advertise' => [
                'bn_route' => 'bn.pages.advertise',
                'en_route' => 'en.pages.advertise',
                'title_bn' => 'বিজ্ঞাপন',
                'title_en' => 'Advertise With Us',
            ],
        ];

        abort_unless(isset($pages[$pageKey]), 404);
        $meta = $pages[$pageKey];

        return view('portal.page', [
            'locale' => $locale,
            'pageKey' => $pageKey,
            'pageTitle' => $locale === 'bn' ? $meta['title_bn'] : $meta['title_en'],
            'switchUrl' => $locale === 'bn' ? route($meta['en_route']) : route($meta['bn_route']),
            'navCategories' => Category::where('is_active', true)->where('show_in_nav', true)->orderBy('sort_order')->get(),
            'allCategories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
