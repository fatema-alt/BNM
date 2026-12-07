<?php

use App\Http\Controllers\FeedController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

Route::get('/sitemap.xml', [FeedController::class, 'sitemap'])->name('sitemap');
Route::get('/news-sitemap.xml', [FeedController::class, 'newsSitemap'])->name('news-sitemap');
Route::get('/rss', [FeedController::class, 'rss'])->defaults('locale', 'bn')->name('bn.rss');
Route::get('/en/rss', [FeedController::class, 'rss'])->defaults('locale', 'en')->name('en.rss');

// English Edition Routes
Route::prefix('en')->name('en.')->group(function () {
    Route::get('/', [PortalController::class, 'home'])->name('home');
    Route::get('/latest', [PortalController::class, 'latest'])->name('latest');
    Route::get('/search', [PortalController::class, 'search'])->name('search');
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
    Route::get('/tag/{tag}', [PortalController::class, 'tag'])->name('tag');
    Route::get('/{category}', [PortalController::class, 'category'])
        ->where('category', '^(?!admin$|livewire$|storage$|build$|up$|en$)[a-z0-9-]+$')
        ->name('category');
    Route::get('/{category}/{shortCode}', [PortalController::class, 'article'])
        ->where(['category' => '^(?!admin$|livewire$|storage$|build$|up$|en$)[a-z0-9-]+$', 'shortCode' => '[a-zA-Z0-9]+'])
        ->name('article.show');
});
