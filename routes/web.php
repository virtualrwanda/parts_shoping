<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\OrderController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ShopController;

Route::get('/equipment', [\App\Http\Controllers\EquipmentBookingController::class, 'index'])->name('equipment.index');
Route::get('/equipment/sign-in', fn () => redirect()->route('equipment.index', array_filter(['listing' => request()->integer('listing')])))->middleware('auth')->name('equipment.signin');
Route::post('/equipment', [\App\Http\Controllers\EquipmentBookingController::class, 'store'])->middleware(['auth', 'throttle:10,1'])->name('equipment.store');

Route::get('/', [ShopController::class, 'index'])->name('shop.home');
Route::get('/robots.txt', [\App\Http\Controllers\SeoController::class, 'robots'])->name('seo.robots');
Route::get('/sitemap.xml', [\App\Http\Controllers\SeoController::class, 'index'])->name('seo.sitemap');
Route::get('/sitemap-pages.xml', [\App\Http\Controllers\SeoController::class, 'pages'])->name('seo.pages');
Route::get('/sitemap-products-{page}.xml', [\App\Http\Controllers\SeoController::class, 'products'])->whereNumber('page')->name('seo.products');
Route::get('/products/{product}', [\App\Http\Controllers\CustomerController::class, 'product'])->name('shop.product');
Route::get('/compare', [\App\Http\Controllers\CustomerController::class, 'compare'])->name('compare');
Route::post('/compare/{product}', [\App\Http\Controllers\CustomerController::class, 'addComparison'])->name('compare.add');
Route::delete('/compare/{product}', [\App\Http\Controllers\CustomerController::class, 'removeComparison'])->name('compare.remove');
Route::post('/cart/coupon/apply', [ShopController::class, 'applyCoupon'])->name('coupon.apply');
Route::delete('/cart/coupon/remove', [ShopController::class, 'removeCoupon'])->name('coupon.remove');
Route::middleware('guest')->group(function () {
    Route::view('/login/code', 'auth.admin-code')->name('admin-code');
    Route::post('/login/code', [AuthController::class, 'verifyCode'])->middleware('throttle:6,1');
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::view('/signup', 'auth.register')->name('register');
    Route::post('/signup', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::post('/newsletter', [\App\Http\Controllers\NewsletterController::class, 'subscribe'])->middleware('throttle:5,1')->name('newsletter.subscribe');
Route::get('/newsletter/confirm/{subscriber}', [\App\Http\Controllers\NewsletterController::class, 'confirmation'])->middleware('signed:relative')->name('newsletter.confirm');
Route::post('/newsletter/confirm/{subscriber}', [\App\Http\Controllers\NewsletterController::class, 'confirm'])->middleware(['signed:relative', 'throttle:10,1']);
Route::get('/newsletter/unsubscribe/{subscriber}', [\App\Http\Controllers\NewsletterController::class, 'unsubscribePage'])->middleware('signed:relative')->name('newsletter.unsubscribe');
Route::post('/newsletter/unsubscribe/{subscriber}', [\App\Http\Controllers\NewsletterController::class, 'unsubscribe'])->middleware(['signed:relative', 'throttle:10,1']);
Route::get('/cart', [ShopController::class, 'cart'])->name('cart');
Route::post('/cart/{product}', [ShopController::class, 'add'])->name('cart.add');
Route::patch('/cart/{product}', [ShopController::class, 'updateCart'])->name('cart.update');
Route::middleware('auth')->group(function () {
    Route::get('/support', [\App\Http\Controllers\SupportController::class, 'index'])->name('support.index');
    Route::post('/support', [\App\Http\Controllers\SupportController::class, 'store'])->middleware('throttle:5,1')->name('support.store');
    Route::get('/quotes', [\App\Http\Controllers\QuoteController::class, 'index'])->name('quotes.index');
    Route::get('/quotes/create', [\App\Http\Controllers\QuoteController::class, 'create'])->name('quotes.create');
    Route::post('/quotes', [\App\Http\Controllers\QuoteController::class, 'store'])->middleware('throttle:5,1')->name('quotes.store');
    Route::post('/quotes/{quote}/accept', [\App\Http\Controllers\QuoteController::class, 'accept'])->middleware('throttle:10,1')->name('quotes.accept');
    Route::get('/account', [\App\Http\Controllers\CustomerController::class, 'account'])->name('account');
    Route::post('/account/addresses', [\App\Http\Controllers\CustomerController::class, 'saveAddress'])->middleware('throttle:20,1')->name('addresses.store');
    Route::delete('/account/addresses/{address}', [\App\Http\Controllers\CustomerController::class, 'deleteAddress'])->name('addresses.destroy');
    Route::get('/wishlist', [\App\Http\Controllers\CustomerController::class, 'wishlist'])->name('wishlist');
    Route::post('/wishlist/{product}', [\App\Http\Controllers\CustomerController::class, 'save'])->name('wishlist.add');
    Route::delete('/wishlist/{product}', [\App\Http\Controllers\CustomerController::class, 'unsave'])->name('wishlist.remove');
    Route::post('/products/{product}/reviews', [\App\Http\Controllers\CustomerController::class, 'review'])->middleware('throttle:5,1')->name('reviews.store');
    Route::post('/orders/{order}/reorder', [\App\Http\Controllers\CustomerController::class, 'reorder'])->name('orders.reorder');
    Route::get('/checkout', [ShopController::class, 'checkout'])->name('checkout');
    Route::post('/checkout', [ShopController::class, 'placeOrder'])->middleware('throttle:10,1')->name('checkout.store');
    Route::get('/orders', [ShopController::class, 'orders'])->name('orders.index');
    Route::get('/orders/{order}', [ShopController::class, 'order'])->name('orders.show');
    Route::post('/orders/{order}/pawapay', [\App\Http\Controllers\PawapayController::class, 'pay'])->middleware('throttle:3,1')->name('pawapay.pay');
    Route::post('/orders/{order}/pawapay/status', [\App\Http\Controllers\PawapayController::class, 'check'])->middleware('throttle:10,1')->name('pawapay.check');
    Route::post('/orders/{order}/momo', [\App\Http\Controllers\MomoController::class, 'pay'])->middleware('throttle:3,1')->name('momo.pay');
    Route::post('/orders/{order}/momo/status', [\App\Http\Controllers\MomoController::class, 'check'])->middleware('throttle:10,1')->name('momo.check');
});

// Admin Routes
use App\Http\Controllers\Admin\ActivityLogController;

// Admin Routes
Route::prefix('admin')->name('admin.')->middleware(['auth', \App\Http\Middleware\EnsureAdmin::class])->group(function () {
    Route::get('/visitors', [\App\Http\Controllers\Admin\VisitorController::class, 'index'])->name('visitors.index');
    Route::resource('machines', \App\Http\Controllers\Admin\MachineController::class);
    Route::put('/hero-settings', [\App\Http\Controllers\Admin\HeroSlideController::class, 'settings'])->name('hero-slides.settings');
    Route::resource('hero-slides', \App\Http\Controllers\Admin\HeroSlideController::class);
    Route::middleware(\App\Http\Middleware\EnsureSuperAdmin::class)->group(function () {
        Route::get('/email-settings', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'edit'])->name('email.edit');
        Route::put('/email-settings', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'update'])->middleware('throttle:10,1')->name('email.update');
        Route::post('/email-settings/test', [\App\Http\Controllers\Admin\EmailSettingsController::class, 'test'])->middleware('throttle:3,1')->name('email.test');
        Route::get('/payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class, 'edit'])->name('payments.edit');
        Route::put('/payment-settings', [\App\Http\Controllers\Admin\PaymentSettingsController::class, 'update'])->middleware('throttle:10,1')->name('payments.update');
        Route::get('/administrators', [\App\Http\Controllers\Admin\AdministratorController::class, 'index'])->name('administrators.index');
        Route::post('/administrators', [\App\Http\Controllers\Admin\AdministratorController::class, 'store'])->middleware('throttle:10,1')->name('administrators.store');
        Route::patch('/administrators/{administrator}/revoke', [\App\Http\Controllers\Admin\AdministratorController::class, 'revoke'])->middleware('throttle:10,1')->name('administrators.revoke');
    });
    Route::get('/support', [\App\Http\Controllers\SupportController::class, 'adminIndex'])->name('support.index');
    Route::put('/support/{ticket}', [\App\Http\Controllers\SupportController::class, 'respond'])->name('support.respond');
    Route::get('/quotes', [\App\Http\Controllers\QuoteController::class, 'adminIndex'])->name('quotes.index');
    Route::put('/quotes/{quote}', [\App\Http\Controllers\QuoteController::class, 'offer'])->name('quotes.offer');
    Route::get('/equipment', [\App\Http\Controllers\EquipmentBookingController::class, 'manage'])->name('equipment.index');
    Route::post('/equipment/machines', [\App\Http\Controllers\EquipmentBookingController::class, 'publish'])->name('equipment.publish');
    Route::patch('/equipment/{id}', [\App\Http\Controllers\EquipmentBookingController::class, 'decide'])->whereNumber('id')->name('equipment.decide');
    Route::get('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'index'])->name('coupons.index');
    Route::post('/coupons', [\App\Http\Controllers\Admin\CouponController::class, 'store'])->name('coupons.store');
    Route::patch('/coupons/{coupon}', [\App\Http\Controllers\Admin\CouponController::class, 'toggle'])->name('coupons.toggle');
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    
    // Product Management
    Route::resource('products', ProductController::class);
    
    // Category Management
    Route::resource('categories', CategoryController::class);
    
    // Order Management
    Route::resource('orders', OrderController::class);
    
    // Activity Logs
    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity.index');
    Route::get('activity-logs/product/{product}', [ActivityLogController::class, 'productLogs'])->name('activity.product');
    Route::post('activity-logs/clear-old', [ActivityLogController::class, 'clearOld'])->name('activity.clear-old');
});
