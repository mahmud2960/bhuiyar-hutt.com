<?php

namespace App\Providers;

use App\Http\View\Composer\HeaderComposer;
use App\Models\About;
use App\Models\AddPage;
use App\Models\Category;
use App\Models\GeneralSetting;
use App\Models\GoogleFacebookCode;
use App\Models\Order;
use App\Models\PaymentPolicy;
use App\Models\PrivacyPolicy;
use App\Models\RefundPolicy;
use App\Models\TermsCondition;
use App\Repository\Brand\BrandRepository;
use App\Repository\Subcategory\SubcategoryRepository;
use App\Repository\Category\CategoryRepository;
use App\Repository\Color\ColorRepository;
use App\Repository\Interface\BrandInterface;
use App\Repository\Interface\CategoryInterface;
use App\Repository\Interface\ColorInterface;
use App\Repository\Interface\ProductInterface;
use App\Repository\Interface\PageProductInterface;
use App\Repository\Interface\SizeInterface;
use App\Repository\Interface\SubcategoryInterface;
use App\Repository\Product\ProductRepository;
use App\Repository\Product\PageProductRepository;
use App\Repository\Size\SizeRepository;
use App\Support\MetaPurchaseRecord;
use App\Support\MetaCapiCredentials;
use App\Support\Ga4PurchaseRecord;
use App\Support\SiteBrand;
use Illuminate\Contracts\Pagination\Paginator as PaginatorContract;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        $this->app->bind(CategoryInterface::class, CategoryRepository::class);
        $this->app->bind(SubcategoryInterface::class, SubcategoryRepository::class);
        $this->app->bind(BrandInterface::class, BrandRepository::class);
        $this->app->bind(ColorInterface::class, ColorRepository::class);
        $this->app->bind(SizeInterface::class, SizeRepository::class);
        $this->app->bind(ProductInterface::class, ProductRepository::class);
        $this->app->bind(PageProductInterface::class, PageProductRepository::class);

        //View Composer
        View::composer(['frontend.includes.header'], HeaderComposer::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrap();

        $siteName = SiteBrand::name();
        config(['app.name' => $siteName]);
        View::share('siteName', $siteName);
        View::share('siteUrl', SiteBrand::url());

        View::composer(['admin.customer.*', 'admin.user.order_list'], function ($view) {
            if (str_starts_with($view->name(), 'admin.customer.partials.')) {
                return;
            }
            $orders = [];
            foreach ($view->getData() as $value) {
                $items = $value instanceof PaginatorContract ? $value->items() : $value;
                foreach ($items instanceof Collection || is_array($items) ? $items : [$items] as $item) {
                    if ($item instanceof Order && (!$item->relationLoaded('metaPurchase') || !$item->relationLoaded('ga4Purchase'))) {
                        $orders[spl_object_id($item)] = $item;
                    }
                }
            }
            if ($orders && MetaPurchaseRecord::available()) {
                (new EloquentCollection(array_values($orders)))->load('metaPurchase');
                $view->with('orderMetaCredentialsReady', MetaCapiCredentials::resolve() !== null);
            }
            if ($orders && Ga4PurchaseRecord::available()) {
                (new EloquentCollection(array_values($orders)))->load('ga4Purchase');
            }
        });

        View::composer('*', function ($view){
            // These views receive the data they need from their controllers.
            if (in_array($view->name(), ['frontend.order-tracking', 'admin.home.dashboard-overview'], true)
                || str_starts_with($view->name(), 'admin.customer.partials.')
                || str_starts_with($view->name(), 'frontend.landing-pages.')) {
                return;
            }

            $view->with('categories', Category::where('status', 1)->orderBy('priority', 'asc')->get());
            $view->with('allPages', AddPage::where('status', 1)->get());
            $view->with('privacy', PrivacyPolicy::first());
            $view->with('terms', TermsCondition::first());
            $view->with('refund', RefundPolicy::first());
            $view->with('payment', PaymentPolicy::first());
            $view->with('about', About::first());
            $view->with('code', GoogleFacebookCode::first());
            $view->with('setting', GeneralSetting::first());
        });
    }
}
