
<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\LandingPageController;

/*
|--------------------------------------------------------------------------
| Masemart Dynamic Landing Page Builder
|--------------------------------------------------------------------------
|
| The web middleware is applied in RouteServiceProvider.
| Only authenticated admin accounts can access these routes.
|
*/

Route::prefix('admin/landing-pages')
    ->name('admin.landing-pages.')
    ->middleware('isAdmin')
    ->group(function () {

        // Landing Page List
        Route::get('/', [
            LandingPageController::class,
            'index'
        ])->name('index');

        // Create Form
        Route::get('/create', [
            LandingPageController::class,
            'create'
        ])->name('create');

        // Save New Landing Page
        Route::post('/', [
            LandingPageController::class,
            'store'
        ])->name('store');

        // Edit Form
        Route::get('/{landingPage}/edit', [
            LandingPageController::class,
            'edit'
        ])->name('edit');

        // Update Landing Page
        Route::put('/{landingPage}', [
            LandingPageController::class,
            'update'
        ])->name('update');

        // Publish
        Route::post('/{landingPage}/publish', [
            LandingPageController::class,
            'publish'
        ])->name('publish');

        // Unpublish
        Route::post('/{landingPage}/unpublish', [
            LandingPageController::class,
            'unpublish'
        ])->name('unpublish');
    });
