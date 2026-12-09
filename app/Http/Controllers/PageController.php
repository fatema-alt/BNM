<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\StaticPage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PageController extends Controller
{
    public function show(Request $request, string $pageKey): View
    {
        $locale = $request->is('en', 'en/*') ? 'en' : 'bn';

        $pages = [
            'about' => ['bn_route' => 'bn.pages.about', 'en_route' => 'en.pages.about', 'title_bn' => 'আমাদের সম্পর্কে', 'title_en' => 'About Us'],
            'contact' => ['bn_route' => 'bn.pages.contact', 'en_route' => 'en.pages.contact', 'title_bn' => 'যোগাযোগ', 'title_en' => 'Contact Us'],
            'privacy' => ['bn_route' => 'bn.pages.privacy', 'en_route' => 'en.pages.privacy', 'title_bn' => 'গোপনীয়তা নীতি', 'title_en' => 'Privacy Policy'],
            'advertise' => ['bn_route' => 'bn.pages.advertise', 'en_route' => 'en.pages.advertise', 'title_bn' => 'বিজ্ঞাপন', 'title_en' => 'Advertise With Us'],
            'editorial-policy' => ['bn_route' => 'bn.pages.editorial', 'en_route' => 'en.pages.editorial', 'title_bn' => 'সম্পাদকীয় নীতিমালা', 'title_en' => 'Editorial Policy'],
            'corrections-policy' => ['bn_route' => 'bn.pages.corrections', 'en_route' => 'en.pages.corrections', 'title_bn' => 'সংশোধনী নীতি', 'title_en' => 'Corrections Policy'],
            'terms' => ['bn_route' => 'bn.pages.terms', 'en_route' => 'en.pages.terms', 'title_bn' => 'নীতি ও শর্ত', 'title_en' => 'Terms & Conditions'],
        ];

        abort_unless(isset($pages[$pageKey]), 404);
        $meta = $pages[$pageKey];

        $record = Schema::hasTable('static_pages')
            ? StaticPage::where('slug', $pageKey)->where('is_published', true)->first()
            : null;

        return view('portal.page', [
            'locale' => $locale,
            'pageKey' => $pageKey,
            'pageTitle' => $record ? $record->title($locale) : ($locale === 'bn' ? $meta['title_bn'] : $meta['title_en']),
            'pageBody' => $record?->body($locale),
            'switchUrl' => $locale === 'bn' ? route($meta['en_route']) : route($meta['bn_route']),
            'navCategories' => Category::where('is_active', true)->where('show_in_nav', true)->orderBy('sort_order')->get(),
            'allCategories' => Category::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }
}
