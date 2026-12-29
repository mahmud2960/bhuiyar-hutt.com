<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\GeneralDataController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;

Route::get('/health', function () {
    return response()->json([
        'status' => 'ok',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('api.health');

Route::post('/webhooks/steadfast/order-status', \App\Http\Controllers\Api\SteadfastDeliveryWebhookController::class)
    ->name('webhooks.steadfast.order-status');

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// Featured Products
Route::get('/feature/products', [\App\Http\Controllers\Frontend\FeatureProductController::class, 'products']);
Route::get('/feature/products/list', [\App\Http\Controllers\Frontend\FeatureProductController::class, 'list']);

Route::get('/hot/products', [\App\Http\Controllers\Frontend\HotProductController::class, 'products']);
Route::get('/hot/products/list', [\App\Http\Controllers\Frontend\HotProductController::class, 'list']);

Route::get('/discount/products', [\App\Http\Controllers\Frontend\DiscountProductController::class, 'products']);
Route::get('/discount/products/list', [\App\Http\Controllers\Frontend\DiscountProductController::class, 'list']);

Route::get('/new-arrival/products', [\App\Http\Controllers\Frontend\NewArrivalProductController::class, 'products']);
Route::get('/new-arrival/products/list', [\App\Http\Controllers\Frontend\NewArrivalProductController::class, 'list']);

Route::get('/top/products', [\App\Http\Controllers\Frontend\TopProductController::class, 'products']);
Route::get('/top/products/list', [\App\Http\Controllers\Frontend\TopProductController::class, 'list']);

// Product Filtering
Route::get('/get/categories', [\App\Http\Controllers\Frontend\FrontendController::class, 'categories']);
Route::get('/get/subcategories', [\App\Http\Controllers\Frontend\FrontendController::class, 'subcategories']);
Route::get('/get/brands', [\App\Http\Controllers\Frontend\FrontendController::class, 'brands']);
Route::post('/getFilterProduct', [\App\Http\Controllers\Frontend\FrontendController::class, 'productFiltering']);
Route::get('/get/all/category', [\App\Http\Controllers\Frontend\FrontendController::class, 'getAllCategory']);
Route::get('/shop-products', [\App\Http\Controllers\Frontend\FrontendController::class, 'shopProducts']);
Route::get('/page-products/{type}', [\App\Http\Controllers\Frontend\FrontendController::class, 'getPageProducts']);

// Supplier
Route::get('/supplier/products/{vendor_id}', [\App\Http\Controllers\Frontend\SupplierController::class, 'products']);

// Category Products
Route::get('/category-products/{id}', [\App\Http\Controllers\Frontend\CategoryProductsController::class, 'products']);
Route::get('/subcategory-products/{id}', [\App\Http\Controllers\Frontend\CategoryProductsController::class, 'subcategory_products']);

// Existing Admin Order Endpoints
Route::middleware(['web', 'isAdmin'])->group(function () {
    Route::post('/order/delivery/charge/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'orderUpdate']);
    Route::post('/order/price/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'orderPriceUpdate']);
    Route::post('/order/product/qty/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'qtyUpdate']);
    Route::post('/product/qty/update/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'productQtyUpdate']);
    Route::post('/order/product/color/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'productColorUpdate']);
    Route::post('/order/product/size/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'productSizeUpdate']);
});

// Pathao Webhook
Route::post('/webhooks/pathao/order-status', [\App\Http\Controllers\Admin\ReportController::class, 'webHookForOrderStatus']);

/*
|--------------------------------------------------------------------------
| React Frontend API
|--------------------------------------------------------------------------
*/

// General Data
Route::get('/gtm', [GeneralDataController::class, 'gtm']);
Route::get('/general-data', [GeneralDataController::class, 'getSettings']);
Route::get('/categories', [GeneralDataController::class, 'getCategories']);
Route::get('/home-sliders', [GeneralDataController::class, 'getSliders']);
Route::get('/design4-home', [\App\Http\Controllers\Api\StorefrontDesignFourController::class, 'index']);
Route::get('/about-us', [GeneralDataController::class, 'aboutUs']);
Route::get('/privacy-policy', [GeneralDataController::class, 'privacyPolicy']);
Route::get('/terms-conditions', [GeneralDataController::class, 'termsConditions']);
Route::get('/refund-policy', [GeneralDataController::class, 'refundPolicy']);
Route::get('/payment-policy', [GeneralDataController::class, 'paymentPolicy']);
Route::post('/contact-store', [GeneralDataController::class, 'ContactStore']);
Route::get('/offer-time', [GeneralDataController::class, 'getOfferTime']);

// Products
Route::get('/all-products', [ProductController::class, 'shopProducts']);
Route::get('/type-products', [ProductController::class, 'getProducts']);
Route::get('/product/details/{id}', [ProductController::class, 'getProductById']);
Route::get('/filter-category-products/{slug}', [ProductController::class, 'getProductsByCatId']);
Route::get('/filter-subcategory-products/{slug}', [ProductController::class, 'getProductsBySubCatId']);
Route::get('/product-search/{p_name}', [ProductController::class, 'getProductsSearchByName']);

/*
|--------------------------------------------------------------------------
| Secure Guest Cart API
|--------------------------------------------------------------------------
|
| Guest cart identity is provided using X-Cart-Token.
| No IP address is used for cart ownership.
|
*/

Route::post('/product/add-to-cart/{id}', [ProductController::class, 'productAddtoCart'])->name('storefront.cart.add');

Route::get('/cart-products-count', [ProductController::class, 'countCartProducts'])->name('storefront.cart.count');

Route::get('/get-cart-products', [ProductController::class, 'getCartProducts']);

Route::put('/cart/{id}', [ProductController::class, 'update']);

Route::delete('/delete-cart/{id}', [ProductController::class, 'deleteCart']);

// Checkout
Route::get('/checkout/otp-config', [\App\Http\Controllers\Api\CheckoutOtpController::class, 'config']);
Route::post('/checkout/guard', [\App\Support\CheckoutGuard::class, 'challenge'])
    ->middleware(['check.order.ip', 'throttle:30,1,checkout-guard']);
Route::post('/checkout/otp/send', [\App\Http\Controllers\Api\CheckoutOtpController::class, 'send'])
    ->middleware(['check.order.ip', 'throttle:8,1,checkout-sms', 'checkout.browser:send_otp']);
Route::post('/checkout/otp/verify', [\App\Http\Controllers\Api\CheckoutOtpController::class, 'verify'])
    ->middleware(['check.order.ip', 'throttle:15,1,checkout-otp-verify', 'checkout.browser:verify_otp']);
Route::post('/checkout/incomplete-order', [\App\Http\Controllers\Frontend\IncompleteOrderCaptureController::class, 'checkout'])
    ->middleware(['check.order.ip', 'throttle:30,1,incomplete-order']);
Route::post('/confirm-order', [OrderController::class, 'confirmOrder'])
    ->middleware(['check.order.ip', 'throttle:12,1,checkout-order', 'checkout.browser:storefront_order', \App\Http\Middleware\SendOrderConfirmationSms::class]);

// Order Details
Route::get('/order-details/{orderId}', [OrderController::class, 'orderDetails']);
