<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public const HOME = '/';

    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {

            // React Frontend API
            Route::prefix('api')
                ->middleware('api')
                ->namespace($this->namespace)
                ->group(base_path('routes/api.php'));

            // Website Routes
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/web.php'));

            // Existing Admin Routes
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/admin.php'));

            // Landing Page Admin Builder
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/landing-pages.php'));

            // Public Landing Page and Admin Preview
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/landing-page-public.php'));

            // Supplier Routes
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/supplier.php'));

            // User Routes
            Route::middleware('web')
                ->namespace($this->namespace)
                ->group(base_path('routes/user.php'));
        });
    }

    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)
                ->by(optional($request->user())->id ?: $request->ip());
        });
    }
}
