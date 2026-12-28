<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Frontend\LandingPageController;
use App\Http\Controllers\Frontend\LandingPagePriceController;
use App\Http\Controllers\Frontend\LandingPageCheckoutController;
use App\Http\Controllers\Frontend\LandingPageMediaController;
use App\Http\Controllers\Admin\LandingPageDeleteController;

/*
|--------------------------------------------------------------------------
| Masemart Landing Page Routes
|--------------------------------------------------------------------------
*/

// Public product price quote
Route::get('/landing-media/{path}', LandingPageMediaController::class)
    ->where('path', '.*')
    ->name('landing-pages.media');

Route::get('/lp/{slug}/price', [
    LandingPagePriceController::class,
    'quote',
])
    ->middleware('throttle:60,1')
    ->name('landing-pages.public.price');

Route::post('/lp/{slug}/incomplete-order', [
    \App\Http\Controllers\Frontend\IncompleteOrderCaptureController::class,
    'landing',
])
    ->middleware(['check.order.ip', 'throttle:30,1,incomplete-order'])
    ->name('landing-pages.public.incomplete-order');

// Public direct checkout
Route::post('/lp/{slug}/order', [
    LandingPageCheckoutController::class,
    'store',
])
    ->middleware(['check.order.ip', 'throttle:12,1,checkout-order', 'checkout.browser:landing_order', \App\Http\Middleware\SendOrderConfirmationSms::class])
    ->name('landing-pages.public.order');

// Published landing page
Route::get('/lp/{slug}', [
    LandingPageController::class,
    'show',
])
    ->name('landing-pages.public.show');

// Admin preview
Route::get(
    '/admin/landing-pages/{landingPage}/preview',
    [
        LandingPageController::class,
        'preview',
    ]
)
    ->middleware('isAdmin')
    ->name('admin.landing-pages.preview');

// Admin delete
Route::delete(
    '/admin/landing-pages/{landingPage}',
    LandingPageDeleteController::class
)
    ->middleware('isAdmin')
    ->name('admin.landing-pages.destroy');
