<?php

use App\Http\Controllers\BusinessPromoController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\NewsletterController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/media/{path}', function (string $path) {
    if (str_contains($path, '..')) {
        abort(403);
    }

    $disk = Storage::disk('public');
    if (! $disk->exists($path)) {
        abort(404);
    }

    $fullPath = $disk->path($path);
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $headers = $ext === 'svg' ? ['Content-Type' => 'image/svg+xml'] : [];

    return response()->file($fullPath, array_merge($headers, [
        'Cache-Control' => 'public, max-age=31536000',
    ]));
})->where('path', '.*')->name('media.serve');

Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('sitemap');
Route::get('/news-sitemap.xml', [FeedController::class, 'newsSitemap'])->name('news-sitemap');
Route::get('/rss', [FeedController::class, 'rss'])->defaults('locale', 'bn')->name('bn.rss');
Route::get('/en/rss', [FeedController::class, 'rss'])->defaults('locale', 'en')->name('en.rss');
Route::get('/ads.txt', function () {
    $content = \App\Models\AiNewsSetting::getValue('ads_txt_content', '') ?? '';

    return response($content, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('ads.txt');
Route::post('/newsletter/subscribe', [PortalController::class, 'subscribeNewsletter'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.subscribe');
Route::post('/newsletter/resend-verification', [NewsletterController::class, 'resend'])
    ->middleware('throttle:newsletter')
    ->name('newsletter.resend');
Route::get('/newsletter/verify/{subscriber}', [NewsletterController::class, 'showVerifyConfirmation'])
    ->name('newsletter.verify');
Route::post('/newsletter/verify/{subscriber}', [NewsletterController::class, 'confirmVerify'])
    ->name('newsletter.verify.confirm');
Route::get('/newsletter/preferences/{subscriber}', [NewsletterController::class, 'preferences'])
    ->name('newsletter.preferences');
Route::post('/newsletter/preferences/{subscriber}', [NewsletterController::class, 'updatePreferences'])
    ->name('newsletter.preferences.update');
Route::get('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'showUnsubscribeConfirmation'])
    ->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber}', [NewsletterController::class, 'confirmUnsubscribe'])
    ->name('newsletter.unsubscribe.confirm');
Route::post('/newsletter/webhooks/delivery', [NewsletterController::class, 'webhook'])
    ->middleware('throttle:60,1')
    ->name('newsletter.webhook');
Route::post('/comments', [PortalController::class, 'storeComment'])
    ->middleware('throttle:comments')
    ->name('comments.store');
Route::post('/polls/{poll}/vote', [PortalController::class, 'votePoll'])
    ->middleware('throttle:polls')
    ->name('polls.vote');
Route::get('/promote/availability', [BusinessPromoController::class, 'availability'])
    ->name('promote.availability');
Route::post('/promote/register', [BusinessPromoController::class, 'register'])
    ->middleware('throttle:10,1')
    ->name('promote.register');

// English Edition Routes
Route::prefix('en')->name('en.')->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('home');
    Route::get('/latest', [PortalController::class, 'latest'])->name('latest');
    Route::get('/search', [PortalController::class, 'search'])->name('search');
    Route::get('/live/{slug}', [PortalController::class, 'liveBlog'])->name('live.show');
    Route::get('/topic/{slug}', [PortalController::class, 'topic'])->name('topic.show');
    Route::get('/live/{slug}', [PortalController::class, 'liveBlog'])->name('live.show');
    Route::get('/topic/{slug}', [PortalController::class, 'topic'])->name('topic.show');
    Route::get('/about', [PageController::class, 'show'])->defaults('pageKey', 'about')->name('pages.about');
    Route::get('/contact', [PageController::class, 'show'])->defaults('pageKey', 'contact')->name('pages.contact');
    Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('pageKey', 'privacy')->name('pages.privacy');
    Route::get('/advertise', [PageController::class, 'show'])->defaults('pageKey', 'advertise')->name('pages.advertise');
    Route::get('/promote', [BusinessPromoController::class, 'show'])->name('promote');
    Route::get('/editorial-policy', [PageController::class, 'show'])->defaults('pageKey', 'editorial-policy')->name('pages.editorial');
    Route::get('/corrections-policy', [PageController::class, 'show'])->defaults('pageKey', 'corrections-policy')->name('pages.corrections');
    Route::get('/terms', [PageController::class, 'show'])->defaults('pageKey', 'terms')->name('pages.terms');
    Route::get('/tag/{tag}', [PortalController::class, 'tag'])->name('tag');
    Route::get('/{category}', [PortalController::class, 'category'])
        ->where('category', '[a-z0-9-]+')
        ->name('category');
    Route::get('/{category}/{shortCode}', [PortalController::class, 'article'])
        ->where(['category' => '[a-z0-9-]+', 'shortCode' => '[a-zA-Z0-9]+'])
        ->name('article.show');
});

// Default Bangla Edition Routes
Route::name('bn.')->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('home');
    Route::get('/latest', [PortalController::class, 'latest'])->name('latest');
    Route::get('/search', [PortalController::class, 'search'])->name('search');
    Route::get('/live/{slug}', [PortalController::class, 'liveBlog'])->name('live.show');
    Route::get('/topic/{slug}', [PortalController::class, 'topic'])->name('topic.show');
    Route::get('/about', [PageController::class, 'show'])->defaults('pageKey', 'about')->name('pages.about');
    Route::get('/contact', [PageController::class, 'show'])->defaults('pageKey', 'contact')->name('pages.contact');
    Route::get('/privacy-policy', [PageController::class, 'show'])->defaults('pageKey', 'privacy')->name('pages.privacy');
    Route::get('/advertise', [PageController::class, 'show'])->defaults('pageKey', 'advertise')->name('pages.advertise');
    Route::get('/promote', [BusinessPromoController::class, 'show'])->name('promote');
    Route::get('/editorial-policy', [PageController::class, 'show'])->defaults('pageKey', 'editorial-policy')->name('pages.editorial');
    Route::get('/corrections-policy', [PageController::class, 'show'])->defaults('pageKey', 'corrections-policy')->name('pages.corrections');
    Route::get('/terms', [PageController::class, 'show'])->defaults('pageKey', 'terms')->name('pages.terms');
    Route::get('/tag/{tag}', [PortalController::class, 'tag'])->name('tag');
    Route::get('/{category}', [PortalController::class, 'category'])
        ->where('category', '^(?!admin$|livewire$|storage$|media$|build$|up$|en$)[a-z0-9-]+$')
        ->name('category');
    Route::get('/{category}/{shortCode}', [PortalController::class, 'article'])
        ->where(['category' => '^(?!admin$|livewire$|storage$|media$|build$|up$|en$)[a-z0-9-]+$', 'shortCode' => '[a-zA-Z0-9]+'])
        ->name('article.show');
});
