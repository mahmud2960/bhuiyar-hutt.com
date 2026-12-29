<?php

use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\Ga4ServerSettingController;
use App\Http\Controllers\Admin\MetaCapiSettingController;
use App\Http\Controllers\Admin\NittozController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\OrderIpLogController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\OrderMetaPurchaseController;
use App\Http\Controllers\Admin\IncompleteOrderController;
use App\Http\Controllers\Admin\SubcategoryController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'admin'], function(){
    Route::get('/login', [\App\Http\Controllers\Auth\AdminController::class, 'showAdminLoginForm'])->name('admin.login.form');
    Route::redirect('/login/panel', '/admin/login', 301);
    Route::post('/login', [\App\Http\Controllers\Auth\AdminController::class, 'adminLogin'])->name('admin.login');
    Route::group(['middleware' => 'isAdmin'], function(){
        Route::get('/dashboard', [\App\Http\Controllers\Auth\AdminController::class, 'dashboard'])->name('admin.dashboard');
        Route::post('/logout', [\App\Http\Controllers\Auth\AdminController::class, 'logout'])->name('admin.logout');
    });
});

//Functionality logic
Route::group(['middleware' => 'isAdmin'], function(){
    Route::resource('/categories', CategoryController::class);
    Route::resource('/subcategories', SubcategoryController::class);
    Route::resource('/brands', BrandController::class);

    //General routing
    Route::get('/category-wise-subcategory/{id}', [\App\Http\Controllers\Admin\SubcategoryController::class, 'categoryWiseSubcategory']);
    //Product routing
    Route::get('/products', [\App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
    Route::get('/admin/products/create', [\App\Http\Controllers\Admin\ProductController::class, 'create'])->name('admin.products.create');
    Route::post('/products/store', [\App\Http\Controllers\Admin\ProductController::class, 'store'])->name('products.store');
    Route::get('/admin/variable-products/create', [\App\Http\Controllers\Admin\ProductController::class, 'createVariableProduct'])->name('admin.variable-products.create');
    Route::post('/variable-products/store', [\App\Http\Controllers\Admin\ProductController::class, 'storeVariableProduct'])->name('variable.products.store');
    Route::get('/products/edit/{id}/{slug}', [\App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('products.edit');
    Route::get('/variable-products/edit/{id}/{slug}', [\App\Http\Controllers\Admin\ProductController::class, 'editVariableProduct'])->name('variable.products.edit');
    Route::post('/products/update/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'update'])->name('products.update');
    Route::post('/variable-products/update/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'updateVariableProduct'])->name('variable.products.update');
    Route::get('/products/active/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'active'])->name('products.active');
    Route::get('/products/inactive/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'inactive'])->name('products.inactive');
    Route::get('/products/delete/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'delete'])->name('products.delete');
    Route::get('/top/products/list', [\App\Http\Controllers\Admin\ProductController::class, 'topProductList']);
    Route::get('/top/products/create', [\App\Http\Controllers\Admin\ProductController::class, 'topProductCreate']);
    Route::post('/top/products/store', [\App\Http\Controllers\Admin\ProductController::class, 'topProductStore']);
    Route::get('/top/products/delete/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'topProductDelete']);
    Route::get('/offer/products/list', [\App\Http\Controllers\Admin\ProductController::class, 'offerProductList']);
    Route::get('/offer/products/create', [\App\Http\Controllers\Admin\ProductController::class, 'offerProductCreate']);
    Route::post('/offer/products/store', [\App\Http\Controllers\Admin\ProductController::class, 'offerProductStore']);
    Route::get('/offer/products/delete/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'offerProductDelete']);

    //Gallery Image...
    Route::get('/gallery-image/delete/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'galleryImageDelete']);
    Route::get('/gallery-image/edit/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'galleryImageEdit']);
    Route::post('/gallery-image/update/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'galleryImageUpdate']);

    //offer...
    Route::get('/offers', [OfferController::class, 'offerList']);
    Route::get('/create-offer', [OfferController::class, 'offerCreate']);
    Route::post('/store-offer', [OfferController::class, 'offerStore']);
    Route::get('/edit-offer/{id}', [OfferController::class, 'offerEdit']);
    Route::post('/update-offer/{id}', [OfferController::class, 'offerUpdate']);
    Route::get('/activate-offer/{id}', [OfferController::class, 'offerActivate']);
    Route::get('/inactivate-offer/{id}', [OfferController::class, 'offerInActivate']);
    Route::get('/delete-offer/{id}', [OfferController::class, 'offerDelete']);

    //Product Routing For Dropshipping Purpose...
    Route::get('/dropshipping-products', [\App\Http\Controllers\Admin\ProductController::class, 'dropShippingProducts'])->name('products.dropshipping');
    Route::post('/dropshipping-products/bulk-activate', [\App\Http\Controllers\Admin\ProductController::class, 'bulkActivateDropshipping'])->name('products.dropshipping.bulk-activate');
    Route::get('/admin/dropshipping-products/create', [\App\Http\Controllers\Admin\ProductController::class, 'createDropshippingProduct'])->name('admin.dropshipping-products.create');
    Route::post('/dropshipping-products/store', [\App\Http\Controllers\Admin\ProductController::class, 'storeDropshippingProduct'])->name('dropshipping-products.store');
    Route::post('/dropshipping-variable-products/store', [\App\Http\Controllers\Admin\ProductController::class, 'storeDropshippingVariableProduct'])->name('dropshipping-variable-products.store');

    //Page Products Routing
    Route::get('/page/products', [\App\Http\Controllers\Admin\ProductController::class, 'pageProductIndex'])->name('page.products.index');
    Route::get('/admin/page/products/create', [\App\Http\Controllers\Admin\ProductController::class, 'pageProductcreate'])->name('admin.page.products.create');
    Route::get('/page/products/edit/{id}/{slug}', [\App\Http\Controllers\Admin\ProductController::class, 'pageProductEdit'])->name('page.products.edit');
    Route::post('/page/products/update/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'pageProductUpdate'])->name('page.products.update');

    //======================== All orders =========================//
    // ==================== Tiny Invoice ==================== //

Route::get(
    '/admin/tiny-invoices',
    [\App\Http\Controllers\Admin\TinyInvoiceController::class, 'index']
)->name('admin.tiny-invoice.index');

Route::post(
    '/admin/tiny-invoices/bulk-preview',
    [\App\Http\Controllers\Admin\TinyInvoiceController::class, 'bulkPreview']
)->name('admin.tiny-invoice.bulk-preview');

Route::get(
    '/admin/tiny-invoices/{id}/preview',
    [\App\Http\Controllers\Admin\TinyInvoiceController::class, 'preview']
)->whereNumber('id')
    ->name('admin.tiny-invoice.preview');

// ================== End Tiny Invoice ================== //
    Route::get('/orders', [\App\Http\Controllers\Admin\OrderController::class, 'orders'])->name('customer.products.order');
    Route::get('/order/view/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'ordersView'])->name('customer.products.order.view');
    Route::get('/order/pdf/{orderId}', [\App\Http\Controllers\Admin\OrderController::class, 'ordersPdf'])->name('customer.products.order.pdf');
    Route::get('/pdf', [\App\Http\Controllers\Admin\OrderController::class, 'pdf']);
    Route::post('/process-selected-orders',[\App\Http\Controllers\Admin\OrderController::class, 'processSelectedOrders'])->name('process.selected.orders');
    Route::get('/download/order-csv/{id}',[\App\Http\Controllers\Admin\OrderController::class, 'downloadCSV'])->name('download.orders.csv');

    //Dropshipping purpose....
    Route::get('/dropshipping-order/view/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'dropshippingOrdersView'])->name('customer.products.dropshipping-order.view');
    Route::post('/user/dropshipping-order/transfer/{id}', [\App\Http\Controllers\Admin\ReportController::class, 'userDropshippingOrderTransfer']);

    Route::get('/admin/customer/review', [\App\Http\Controllers\Admin\OrderController::class, 'customerReview']);
    Route::get('/add/customer/review', [\App\Http\Controllers\Admin\OrderController::class, 'customerReviewForm']);
    Route::post('/admin/customer/review/store', [\App\Http\Controllers\Admin\OrderController::class, 'customerReviewStore']);
    Route::get('/admin/customer/review/edit/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'customerReviewEdit']);
    Route::post('/admin/customer/review/update/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'customerReviewUpdate']);
    Route::get('/admin/customer/review/delete/{id}', [\App\Http\Controllers\Admin\OrderController::class, 'customerReviewDelete']);

//    Route::get('pdf', function () {
//        return view('admin.pdf');
//     });

    //======================== Order reports =========================//
    Route::get('/order/report', [\App\Http\Controllers\Admin\ReportController::class, 'ordersReport'])->name('customer.products.order.report');
    Route::get('/order/cancel', [\App\Http\Controllers\Admin\ReportController::class, 'ordersCancel']);
    Route::get('/order/hold', [\App\Http\Controllers\Admin\ReportController::class, 'ordersHold']);
    Route::get('/order/pending', [\App\Http\Controllers\Admin\ReportController::class, 'ordersPending']);
    Route::get('/complete/order', [\App\Http\Controllers\Admin\ReportController::class, 'ordersComplete']);
    Route::get('/order/delivery', [\App\Http\Controllers\Admin\ReportController::class, 'ordersDelivery']);
    Route::get('/all-orders', [\App\Http\Controllers\Admin\ReportController::class, 'allOrders']);
    Route::get('/admin/incomplete-orders', [IncompleteOrderController::class, 'index'])
        ->name('admin.incomplete-orders.index');
    Route::get('/admin/incomplete-orders/{incompleteOrder}/edit', [IncompleteOrderController::class, 'edit'])
        ->whereNumber('incompleteOrder')->name('admin.incomplete-orders.edit');
    Route::post('/admin/incomplete-orders/{incompleteOrder}/convert', [IncompleteOrderController::class, 'convert'])
        ->whereNumber('incompleteOrder')->name('admin.incomplete-orders.convert');
    Route::post('/admin/incomplete-orders/{incompleteOrder}/dismiss', [IncompleteOrderController::class, 'dismiss'])
        ->whereNumber('incompleteOrder')->name('admin.incomplete-orders.dismiss');
    Route::prefix('admin/order-ip-logs')->middleware('isAdmin:super')->name('admin.order-ip-logs')->group(function () {
        Route::get('/', [OrderIpLogController::class, 'index']);
        Route::post('/block', [OrderIpLogController::class, 'block'])->name('.block');
        Route::post('/unblock', [OrderIpLogController::class, 'unblock'])->name('.unblock');
        Route::post('/devices/block', [OrderIpLogController::class, 'blockDevice'])->name('.devices.block');
        Route::post('/devices/unblock', [OrderIpLogController::class, 'unblockDevice'])->name('.devices.unblock');
    });
    Route::post('/orders/{order}/fraud-check', [\App\Http\Controllers\Admin\FraudCheckController::class, 'check'])
        ->whereNumber('order')
        ->name('orders.fraud-check');
    Route::get('/transferred-orders', [\App\Http\Controllers\Admin\ReportController::class, 'transferredOrders']);
    Route::get('/order/pending-payment', [\App\Http\Controllers\Admin\ReportController::class, 'pendingPaymentOrder']);
    Route::get('/today-manual', [\App\Http\Controllers\Admin\ReportController::class, 'todayManual']);
    Route::get('/today-orders', [\App\Http\Controllers\Admin\ReportController::class, 'todayOrders']);
    Route::get('/today-cancel', [\App\Http\Controllers\Admin\ReportController::class, 'todayCancel']);
    Route::get('/today-hold', [\App\Http\Controllers\Admin\ReportController::class, 'todayHold']);
    Route::get('/today-pending', [\App\Http\Controllers\Admin\ReportController::class, 'todayPending']);
    Route::get('/today-delivered', [\App\Http\Controllers\Admin\ReportController::class, 'todayDelivered']);
    Route::get('/all-manual-orders', [\App\Http\Controllers\Admin\ReportController::class, 'allManual']);
    Route::get('/all-website-orders', [\App\Http\Controllers\Admin\ReportController::class, 'allWebsite']);
    Route::get('/deleted/order', [\App\Http\Controllers\Admin\ReportController::class, 'deletedOrder']);
    Route::get('/order/return/list', [\App\Http\Controllers\Admin\ReportController::class, 'orderReturnList']);
    Route::get('/order/damage/list', [\App\Http\Controllers\Admin\ReportController::class, 'orderDamageList']);
    Route::get('/order/missing/list', [\App\Http\Controllers\Admin\ReportController::class, 'orderMissingList']);
    //======================== Order status =========================//
    Route::post('/order/update', [OrderStatusController::class, 'bulk'])->name('admin.orders.status.bulk');
    Route::post('/orders/{order}/status', [OrderStatusController::class, 'update'])->whereNumber('order')->name('admin.orders.status.update');
    Route::middleware('isAdmin:super')->group(function () {
        Route::post('/orders/{order}/meta-purchase', [OrderMetaPurchaseController::class, 'send'])
            ->whereNumber('order')->middleware('throttle:12,1')->name('admin.orders.meta.send');
        Route::post('/orders/{order}/meta-purchase/block', [OrderMetaPurchaseController::class, 'block'])
            ->whereNumber('order')->name('admin.orders.meta.block');
    });
    Route::get('/orders/{order}/status/{status}/reason', [OrderStatusController::class, 'editReason'])->whereNumber('order')->name('admin.orders.status.reason');
    Route::post('/user/order/update/{id}', [\App\Http\Controllers\Admin\ReportController::class, 'userOrderUpdate'])->name('admin.orders.update');
    Route::get('/order/delete/{id}', [\App\Http\Controllers\Admin\ReportController::class, 'orderDetailsDelete']);

    Route::get('/invoice', [\App\Http\Controllers\Admin\ReportController::class, 'invoiceList']);

    //======================== Purchase =========================//
    Route::get('/purchase', [\App\Http\Controllers\Admin\PurchaseController::class, 'purchase']);
    Route::get('/purchase/create', [\App\Http\Controllers\Admin\PurchaseController::class, 'purchaseCreate']);
    Route::post('/purchase/store', [\App\Http\Controllers\Admin\PurchaseController::class, 'purchaseStore']);
    //======================== Purchase =========================//

    //======================== All stocks =========================//
    Route::get('/stocks', [\App\Http\Controllers\Admin\OrderController::class, 'stocks'])->name('products.stock');

    //========== Customer and Supplier list ===============//
    Route::get('/supplier/list', [\App\Http\Controllers\Admin\AdminController::class, 'supplierList']);
    Route::get('/supplier/active/{supplier}', [\App\Http\Controllers\Admin\AdminController::class, 'supplierActive']);
    Route::get('/supplier/inactive/{supplier}', [\App\Http\Controllers\Admin\AdminController::class, 'supplierInactive']);
    Route::get('/supplier/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'supplierDelete']);
    Route::get('/customer/list', [\App\Http\Controllers\Admin\AdminController::class, 'customerList']);
    Route::get('/customer/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'customerDelete']);
    Route::get('/contacts', [\App\Http\Controllers\Admin\AdminController::class, 'contacts']);
    Route::get('/contact/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'contactDelete']);

    //========== Website settings ===============//
    Route::get('/slider/list', [\App\Http\Controllers\Admin\AdminController::class, 'sliderList']);
    Route::get('/slider/create', [\App\Http\Controllers\Admin\AdminController::class, 'sliderCreate']);
    Route::post('/slider/store', [\App\Http\Controllers\Admin\AdminController::class, 'sliderStore']);
    Route::get('/slider/edit/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'sliderEdit']);
    Route::post('/slider/update/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'sliderUpdate']);
    Route::get('/slider/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'sliderDelete']);

    Route::get('/banner/add', [\App\Http\Controllers\Admin\SettingController::class, 'bannerAdd']);
    Route::get('/banner/list', [\App\Http\Controllers\Admin\SettingController::class, 'bannerList']);
    Route::post('/banner/store', [\App\Http\Controllers\Admin\SettingController::class, 'bannerStore']);
    Route::get('/banner/edit/{id}', [\App\Http\Controllers\Admin\SettingController::class, 'bannerEdit']);
    Route::post('/banner/update/{banner}', [\App\Http\Controllers\Admin\SettingController::class, 'bannerUpdate']);
    Route::get('/banner/delete/{banner}', [\App\Http\Controllers\Admin\SettingController::class, 'bannerDelete']);

    Route::get('/settings', [\App\Http\Controllers\Admin\SettingController::class, 'generalSetting']);
    Route::post('/settings/update', [\App\Http\Controllers\Admin\SettingController::class, 'updateGeneralSetting']);

    Route::get('/admin/storefront-theme', [\App\Http\Controllers\Admin\StorefrontThemeController::class, 'edit'])
        ->middleware('isAdmin:super')->name('admin.storefront-theme');
    Route::post('/admin/storefront-theme', [\App\Http\Controllers\Admin\StorefrontThemeController::class, 'update'])
        ->middleware('isAdmin:super')->name('admin.storefront-theme.update');
    Route::post('/admin/storefront-theme/market-home', [\App\Http\Controllers\Admin\StorefrontThemeController::class, 'updateMarketHome'])
        ->middleware('isAdmin:super')->name('admin.storefront-theme.market-home');
    Route::get('/admin/storefront-design4', [\App\Http\Controllers\Admin\StorefrontDesignFourController::class, 'edit'])
        ->middleware('isAdmin:super')->name('admin.storefront-design4');
    Route::post('/admin/storefront-design4', [\App\Http\Controllers\Admin\StorefrontDesignFourController::class, 'update'])
        ->middleware('isAdmin:super')->name('admin.storefront-design4.update');
    Route::post('/admin/storefront-design4/banners', [\App\Http\Controllers\Admin\StorefrontDesignFourController::class, 'uploadBanners'])
        ->middleware('isAdmin:super')->name('admin.storefront-design4.banners.upload');

    Route::get('/admin/gtm', [\App\Http\Controllers\Admin\SettingController::class, 'gtmForm']);
    Route::post('/admin/gtm/store', [\App\Http\Controllers\Admin\SettingController::class, 'gtmStore'])->name('admin.gtm.store');
    Route::get('/admin/fraud-checker', [\App\Http\Controllers\Admin\SettingController::class, 'fraudCheckerForm'])
        ->middleware('isAdmin:super')
        ->name('admin.fraud-checker');
    Route::post('/admin/fraud-checker', [\App\Http\Controllers\Admin\SettingController::class, 'fraudCheckerStore'])
        ->middleware('isAdmin:super')
        ->name('admin.fraud-checker.store');
    Route::get('/admin/steadfast', [\App\Http\Controllers\Admin\SettingController::class, 'steadfastForm'])
        ->middleware('isAdmin:super')
        ->name('admin.steadfast');
    Route::post('/admin/steadfast', [\App\Http\Controllers\Admin\SettingController::class, 'steadfastStore'])
        ->middleware('isAdmin:super')
        ->name('admin.steadfast.store');
    Route::get('/admin/checkout-otp', [\App\Http\Controllers\Admin\SettingController::class, 'otpForm'])
        ->middleware('isAdmin:super')
        ->name('admin.checkout-otp');
    Route::post('/admin/checkout-otp', [\App\Http\Controllers\Admin\SettingController::class, 'otpStore'])
        ->middleware('isAdmin:super')
        ->name('admin.checkout-otp.store');
    Route::get('/admin/order-confirmation-sms', [\App\Http\Controllers\Admin\OrderSmsSettingController::class, 'edit'])
        ->middleware('isAdmin:super')
        ->name('admin.order-confirmation-sms');
    Route::post('/admin/order-confirmation-sms', [\App\Http\Controllers\Admin\OrderSmsSettingController::class, 'update'])
        ->middleware('isAdmin:super')
        ->name('admin.order-confirmation-sms.update');
    Route::middleware('isAdmin:super')->group(function () {
        Route::get('/admin/meta-capi', [MetaCapiSettingController::class, 'edit'])->name('admin.meta-capi');
        Route::post('/admin/meta-capi', [MetaCapiSettingController::class, 'update'])->name('admin.meta-capi.update');
        Route::get('/admin/ga4-server', [Ga4ServerSettingController::class, 'edit'])->name('admin.ga4-server');
        Route::post('/admin/ga4-server', [Ga4ServerSettingController::class, 'update'])->name('admin.ga4-server.update');
        Route::post('/admin/ga4-server/orders/{order}/retry', [Ga4ServerSettingController::class, 'retry'])
            ->whereNumber('order')->middleware('throttle:12,1')->name('admin.ga4-server.retry');
        Route::prefix('admin/dropshipping')->name('admin.nittoz.')->group(function () {
            Route::get('/settings', [NittozController::class, 'edit'])->name('settings');
            Route::post('/settings', [NittozController::class, 'update'])->name('settings.update');
            Route::get('/catalogue', [NittozController::class, 'index'])->name('catalogue');
            Route::post('/catalogue/import-all', [NittozController::class, 'bulk'])->name('bulk');
            Route::get('/products/{id}', [NittozController::class, 'product'])->whereNumber('id')->name('product');
            Route::post('/products/{id}/import', [NittozController::class, 'import'])->whereNumber('id')->name('import');
            Route::post('/orders/{id}/update', [NittozController::class, 'saveOrder'])->whereNumber('id')->name('orders.update');
            Route::post('/orders/{id}/transfer', [NittozController::class, 'transfer'])->whereNumber('id')->name('transfer');
        });
    });

    //============== privacy pages ==================//
    Route::get('/admin/privacy/policy', [\App\Http\Controllers\Admin\SettingController::class, 'privacyPolicy']);
    Route::post('/admin/privacy/policy/store', [\App\Http\Controllers\Admin\SettingController::class, 'privacyPolicyStore'])->name('admin.privacy.policy.store');

    Route::get('/admin/terms/condition', [\App\Http\Controllers\Admin\SettingController::class, 'termsCondition']);
    Route::post('/admin/terms/condition/store', [\App\Http\Controllers\Admin\SettingController::class, 'termsConditionStore'])->name('admin.terms.condition.store');

    Route::get('/admin/refund/policy', [\App\Http\Controllers\Admin\SettingController::class, 'refundPolicy']);
    Route::post('/admin/refund/policy/store', [\App\Http\Controllers\Admin\SettingController::class, 'refundPolicyStore'])->name('admin.refund.policy.store');

    Route::get('/admin/payment/policy', [\App\Http\Controllers\Admin\SettingController::class, 'paymentPolicy']);
    Route::post('/admin/payment/policy/store', [\App\Http\Controllers\Admin\SettingController::class, 'paymentPolicyStore'])->name('admin.payment.policy.store');

    Route::get('/admin/about', [\App\Http\Controllers\Admin\SettingController::class, 'adminAbout']);
    Route::post('/admin/about/store', [\App\Http\Controllers\Admin\SettingController::class, 'adminAboutStore'])->name('admin.about.store');

    //============== Blog ==================//
    Route::group(['prefix' => 'blog'], function(){
        Route::get('/list', [\App\Http\Controllers\Admin\BlogController::class, 'index']);
        Route::get('/create', [\App\Http\Controllers\Admin\BlogController::class, 'create']);
        Route::post('/store', [\App\Http\Controllers\Admin\BlogController::class, 'store']);
        Route::get('/edit/{blog}', [\App\Http\Controllers\Admin\BlogController::class, 'edit']);
        Route::post('/update/{blog}', [\App\Http\Controllers\Admin\BlogController::class, 'update']);
        Route::get('/delete/{blog}', [\App\Http\Controllers\Admin\BlogController::class, 'destroy']);

        Route::get('/active/{blog}', [\App\Http\Controllers\Admin\BlogController::class, 'active']);
        Route::get('/inactive/{blog}', [\App\Http\Controllers\Admin\BlogController::class, 'inactive']);
    });

    Route::get('/product/size/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'sizeDelete']);
    Route::get('/product/color/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'colorDelete']);

    Route::get('/page/list', [\App\Http\Controllers\Admin\AdminController::class, 'pageList']);
    Route::get('/page/create', [\App\Http\Controllers\Admin\AdminController::class, 'pageCreate']);
    Route::post('/page/store', [\App\Http\Controllers\Admin\AdminController::class, 'pageStore']);
    Route::get('/page/edit/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'pageEdit']);
    Route::post('/page/update/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'pageUpdate']);
    Route::get('/page/delete/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'pageDelete']);
    Route::get('/page/active/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'pageActive']);
    Route::get('/page/inactive/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'pageInactive']);


    //User
    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index']);
    Route::get('/add-user', [App\Http\Controllers\Admin\UserController::class, 'addUser']);
    Route::post('/store-user', [App\Http\Controllers\Admin\UserController::class, 'storeUser']);
    Route::get('/activate-user/{id}', [App\Http\Controllers\Admin\UserController::class, 'activateUser']);
    Route::get('/inactivate-user/{id}', [App\Http\Controllers\Admin\UserController::class, 'inActivateUser']);
    Route::get('/edit-user/{id}', [App\Http\Controllers\Admin\UserController::class, 'editUser']);
    Route::post('/update-user/{id}', [App\Http\Controllers\Admin\UserController::class, 'updateUser']);
    Route::get('/delete-user/{id}', [App\Http\Controllers\Admin\UserController::class, 'deleteUser']);
    Route::get('/user/details/{id}', [App\Http\Controllers\Admin\UserController::class, 'detailsUser']);
    Route::get('/user/order-list/{order_type}/{user_id}', [App\Http\Controllers\Admin\UserController::class, 'orderListUser']);
    Route::get('/user/order-list/today/{order_type}/{user_id}', [App\Http\Controllers\Admin\UserController::class, 'orderListTodayUser']);
    Route::get('/user/assign', [App\Http\Controllers\Admin\UserController::class, 'userAssignOrderList']);
    Route::post('/assign-users/for-selected-orders', [App\Http\Controllers\Admin\UserController::class, 'assignUserOrder']);
    //User

    //Manual Order...
    Route::get('order/add-manually', [\App\Http\Controllers\Admin\AdminController::class, 'addManualOrder']);
    Route::get('order/checkout-manually/{product_id}', [\App\Http\Controllers\Admin\AdminController::class, 'checkoutManualOrder']);
    Route::post('order/checkout-manually/multiple', [\App\Http\Controllers\Admin\AdminController::class, 'checkoutManualMultipleOrder']);
    //Manual Order...

    //Pathao API Test...
    Route::get('pathao/city-list', [\App\Http\Controllers\Admin\PathaoCourierController::class, 'cityList']);
    Route::get('pathao/zone-list/{cityId}', [\App\Http\Controllers\Admin\PathaoCourierController::class, 'zoneList']);
    Route::get('pathao/area-list/{zoneId}', [\App\Http\Controllers\Admin\PathaoCourierController::class, 'areaList']);
    Route::get('pathao/create-new-parcel', [\App\Http\Controllers\Admin\PathaoCourierController::class, 'createNewParcel']);
    Route::get('pathao/store-list', [\App\Http\Controllers\Admin\PathaoCourierController::class, 'storeList']);
    //Pathao API Test...

    //Pathao API Implementation...
    Route::get('/get-zones/{cityId}', [\App\Http\Controllers\Admin\OrderController::class, 'zoneList']);
    //Pathao API Implementation...

    //Expenses...
    Route::get('/expenses', [\App\Http\Controllers\Admin\AdminController::class, 'expenseList']);
    Route::get('/add-expense', [\App\Http\Controllers\Admin\AdminController::class, 'showAddxpenseForm']);
    Route::post('/store-expense', [\App\Http\Controllers\Admin\AdminController::class, 'storeExpense']);
    Route::get('/edit-expense/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'editExpense']);
    Route::post('/update-expense/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'updateExpense']);
    //Expenses...

    //Payment Reports...
    Route::get('/payment-reports', [\App\Http\Controllers\Admin\AdminController::class, 'paymentList']);
    //Payment Reports

    //Credentials...
    Route::get('/admin/show/credentials', [\App\Http\Controllers\Admin\AdminController::class, 'showCredentials']);
    Route::post('/admin/update/credentials', [\App\Http\Controllers\Admin\AdminController::class, 'updateCredentials']);

    //droploo Product API......
    Route::get('/droploo-products', [\App\Http\Controllers\Admin\ProductController::class, 'droplooProductList']);
    Route::get('/add-droploo-product/{id}', [\App\Http\Controllers\Admin\ProductController::class, 'droplooProductAdd']);
});
