<?php

use App\Http\Controllers\StorefrontController;
use App\Http\Controllers\Frontend\OrderTrackingController;
use Illuminate\Support\Facades\Route;
use App\Exports\FacebookCatalogExport;
use Maatwebsite\Excel\Facades\Excel;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Public maintenance routes /clear and /migrate have been
| removed for security. Use Artisan via terminal instead.
|
*/

// Facebook Catalog
Route::get('/export/facebook-catalog', function () {
    return Excel::download(
        new FacebookCatalogExport,
        'facebook_catalog.csv'
    );
});

// Sitemap
Route::get('/sitemap.xml', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'sitemap'
]);

// Social Login
Route::get('auth/facebook', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'redirectToFacebook'
]);

Route::get('auth/facebook/callback', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'loginWithFacebook'
]);

// React storefront. Keep this explicit list ahead of the legacy web routes so
// browser refreshes and direct links resolve to the SPA without capturing
// admin, API, uploaded-media or other Laravel routes.
Route::get('/{storefrontPath?}', StorefrontController::class)
    ->where('storefrontPath', '^(?:shop|all-categories|product-category/[^/]+|product-subcategory/[^/]+|product-search/[^/]+|product-details/[^/]+|variable-details/[^/]+|cart|checkout|success-order/[^/]+|about-us|contact-us|privacy|payment|refund|terms-condition)?$')
    ->name('front.home');

Route::get('/shops', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'shops'
]);

Route::get('/search/products', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'allProducts'
]);

Route::get('/view/product/search', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'showSearchProduct'
]);

Route::get('/get/search/data', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'searchData'
]);

Route::get('/product/{slug}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'productDetails'
]);

Route::get('/page-product/{slug}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'pageProductDetails'
]);

Route::get('/get/categories', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'categories'
]);

Route::get('/get/related/products', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'getRelatedProducts'
]);

Route::get('/page/products/{type}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'pageProducts'
]);

// Type Categories
Route::get('/{type}/product', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'showTypeProduct'
]);

// Blogs
Route::get('/all/blogs', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'blogs'
]);

Route::get('/blog-details/{slug}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'blogDetails'
]);

// Return Process
// Keep the legacy link compatible with the React storefront's refund page.
// This redirect is intentionally deployed from the document root.
Route::redirect('/return/process', '/refund');

Route::get('/return/process', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'productReturnProcess'
]);

Route::post('/customer/product/return/info', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'productReturnProcessStore'
]);

// Contact
Route::get('/contact-us', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'contactUs'
]);

Route::post('/contact/store', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'contact'
]);

// Policies
Route::get('/privacy-policy', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'privacyPolicy'
]);

Route::get('/payment-policy', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'paymentPolicy'
]);

Route::get('/shipping-policy', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'shippingPolicy'
]);

Route::get('/return-policy', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'returnPolicy'
]);

Route::get('/refund-policy', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'refundPolicy'
]);

Route::get('/about-us', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'aboutUs'
]);

Route::get('/term-conditions', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'termConditions'
]);

Route::get('/career', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'career'
]);

Route::get('/order/track', StorefrontController::class)->name('orders.track');
Route::get('/order/track/sms/{orderId}', [OrderTrackingController::class, 'openSmsLink'])
    ->where('orderId', '[1-9][0-9]{0,19}')
    ->middleware('throttle:30,5,order-tracking-sms:')
    ->withoutMiddleware([\Flasher\Laravel\Middleware\FlasherMiddleware::class])
    ->block(30, 10)->name('orders.track.sms');

Route::prefix('order/track/form')->withoutMiddleware([\Flasher\Laravel\Middleware\FlasherMiddleware::class])->group(function () {
    Route::get('/', [OrderTrackingController::class, 'show'])->block(30, 10)->name('orders.track.form');
    Route::post('/', [OrderTrackingController::class, 'search'])->middleware('throttle:12,5,order-tracking:')
        ->block(30, 10)->name('orders.track.search');
    Route::post('/reset', [OrderTrackingController::class, 'reset'])->block(30, 10)->name('orders.track.reset');
});

// Reviews
Route::post('/product/review', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'productReview'
]);

Route::get('/product/review/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'productReviewCount'
]);

Route::get('/product/avg/review/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'productDetailsReview'
]);

Route::get('/product/fivestar/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'fiveStarRating'
]);

Route::get('/product/fourstar/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'fourStarRating'
]);

Route::get('/product/threestar/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'threeStarRating'
]);

Route::get('/product/twostar/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'twoStarRating'
]);

Route::get('/product/onestar/count/{product_id}', [
    App\Http\Controllers\Frontend\ReviewController::class,
    'oneStarRating'
]);

// Category Products
Route::get('/products/{slug}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'categoryProducts'
]);

Route::get('/subcategory/products/{slug}', [
    App\Http\Controllers\Frontend\FrontendController::class,
    'subcategoryProducts'
])->name('subcategory.products');

// Product Collections
Route::get('/feature/products', [
    App\Http\Controllers\Frontend\FeatureProductController::class,
    'index'
]);

Route::get('/hot/products', [
    App\Http\Controllers\Frontend\HotProductController::class,
    'index'
]);

Route::get('/discount/products', [
    App\Http\Controllers\Frontend\DiscountProductController::class,
    'index'
]);

Route::get('/new-arrival/products', [
    App\Http\Controllers\Frontend\NewArrivalProductController::class,
    'index'
]);

Route::get('/top/products', [
    App\Http\Controllers\Frontend\TopProductController::class,
    'index'
]);

Route::get('/upcomming/products', [
    App\Http\Controllers\Frontend\UpcommingProductController::class,
    'upcommingProducts'
]);

// Legacy Web Cart
Route::get('/user/cart/products', [
    App\Http\Controllers\Frontend\CartController::class,
    'userCartProducts'
]);

Route::get('/get/customer/products/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'getUserCartProducts'
]);

Route::get('/add/to/cart/{product}/{cart_type}', [
    App\Http\Controllers\Frontend\CartController::class,
    'addToCart'
]);

Route::post('/add/to/cart/details/page/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'addToCartDetailsPage'
]);

Route::get('/cart/products', [
    App\Http\Controllers\Frontend\CartController::class,
    'cartProducts'
]);

Route::get('/get/combo/products', [
    App\Http\Controllers\Frontend\CartController::class,
    'comboProducts'
]);

Route::get('/cart/products/count', [
    App\Http\Controllers\Frontend\CartController::class,
    'totalCartProducts'
]);

Route::get('/cart/products/price', [
    App\Http\Controllers\Frontend\CartController::class,
    'totalCartProductsPrice'
]);

Route::get('/remove/cart/product/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'removeCartProduct'
]);

Route::get('/cart-product-update/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'updateCartProduct'
]);

Route::get('/cart-product-decrement/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'decrementCartProduct'
]);

Route::post('/cart-update/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'cartUpdate'
]);

Route::get('/cart/product/delete/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'cartProductDelete'
]);

Route::get('/district-wise-sub_district/{id}', [
    App\Http\Controllers\Frontend\CartController::class,
    'subDistrictList'
]);

// Legacy Web Checkout
Route::get('/checkout', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'checkout'
]);

Route::post('/customer/checkout', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'customer_checkout'
])->middleware('check.order.ip')->name('customer.checkout');

// Obsolete public payment handler used client-entered prices. Send old links to the guarded storefront.
Route::get('/payment', fn () => redirect('/checkout'))->name('customer.payment.form');
Route::post('/customer/payment', fn () => redirect('/checkout', 303))
    ->middleware('check.order.ip')->name('customer.payment');

Route::get('/order/complete', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'completeOrder'
])->name('complete.order');

Route::post('/customer/order/confirm', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'customerOrderConfirm'
])->middleware('check.order.ip:manual-admin');

Route::post('/customer/order/confirm/manual', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'customerOrderConfirmManual'
])->middleware('check.order.ip:manual-admin');

Route::get('/product/delete/form/cart/{id}', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'cartProductDelete'
]);

Route::get('/order-received/{order_id}', [
    App\Http\Controllers\Frontend\CheckoutController::class,
    'customerOrderThankyou'
]);

// Laravel Authentication
Auth::routes();

Route::get('/home', [
    App\Http\Controllers\HomeController::class,
    'index'
])->name('home');
