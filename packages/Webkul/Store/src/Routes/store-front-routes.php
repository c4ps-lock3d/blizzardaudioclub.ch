<?php

use Illuminate\Support\Facades\Route;
use Webkul\Store\Http\Controllers\CompareController;
use Webkul\Store\Http\Controllers\HomeController;
use Webkul\Store\Http\Controllers\PageController;
use Webkul\Store\Http\Controllers\ProductController;
use Webkul\Store\Http\Controllers\ProductsCategoriesProxyController;
use Webkul\Store\Http\Controllers\SearchController;
use Webkul\Store\Http\Controllers\SubscriptionController;

Route::group(['middleware' => ['locale', 'theme', 'currency']], function () {
    /**
     * CMS pages.
     */
    Route::get('page/{slug}', [PageController::class, 'view'])
        ->name('shop.cms.page')
        ->middleware('cacheResponse');

    /**
     * Fallback route.
     */
    Route::fallback(ProductsCategoriesProxyController::class.'@index')
        ->name('shop.product_or_category.index')
        ->middleware('cacheResponse');

    /**
     * Store front home.
     */
    Route::get('/', [HomeController::class, 'index'])
        ->name('shop.home.index')
        ->middleware('cacheResponse');

    Route::get('contact-us', [HomeController::class, 'contactUs'])
        ->name('shop.home.contact_us')
        ->middleware('cacheResponse');

    Route::get('location-sono-ecrans-geants-beamers', [HomeController::class, 'locationSono'])
        ->name('store.home.location-sono-ecrans-geants-beamers')
        ->middleware('cacheResponse');

    Route::get('artistes', [HomeController::class, 'artisteslist'])
        ->name('shop.home.artisteslist')
        ->middleware('cacheResponse');

    Route::get('a-propos', [HomeController::class, 'aPropos'])
        ->name('store.home.a_propos')
        ->middleware('cacheResponse');

    Route::get('engagements-2027', [HomeController::class, 'engagements2027'])
        ->name('store.home.engagements-2027')
        ->middleware('cacheResponse');
        
    Route::get('artistes/{slug}-{artistes}', [HomeController::class, 'artisteView'])
    ->where([
        'artistes'=>'[0-9]+',
        'slug'=>'[a-z0-9\-]+'
    ])
    ->name('shop.artiste-view')
    ->middleware('cacheResponse');

    Route::post('contact-us/send-mail', [HomeController::class, 'sendContactUsMail'])
        ->name('shop.home.contact_us.send_mail')
        ->middleware('cacheResponse');

    /**
     * Store front search.
     */
    Route::get('search', [SearchController::class, 'index'])
        ->name('shop.search.index')
        ->middleware('cacheResponse');

    Route::post('search/upload', [SearchController::class, 'upload'])->name('shop.search.upload');

    /**
     * Subscription routes.
     */
    Route::controller(SubscriptionController::class)->group(function () {
        Route::post('subscription', 'store')->name('shop.subscription.store');

        Route::get('subscription/{token}', 'destroy')->name('shop.subscription.destroy');
    });

    /**
     * Compare products
     */
    Route::get('compare', [CompareController::class, 'index'])
        ->name('shop.compare.index')
        ->middleware('cacheResponse');

    /**
     * Downloadable products
     */
    Route::controller(ProductController::class)->group(function () {
        Route::get('downloadable/download-sample/{type}/{id}', 'downloadSample')->name('shop.downloadable.download_sample');

        Route::get('product/{id}/{attribute_id}', 'download')->defaults('_config', [
            'view' => 'shop.products.index',
        ])->name('shop.product.file.download');
    });
});
