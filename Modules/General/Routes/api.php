<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Http\Controllers\OrderController;
use Modules\General\Http\Controllers\AddressController;
use Modules\General\Http\Controllers\BannerController;
use Modules\General\Http\Controllers\CouponController;
use Modules\General\Http\Controllers\CurrencyController;
use Modules\General\Http\Controllers\GeoController;
use Modules\General\Http\Controllers\InvitationController;
use Modules\General\Http\Controllers\MetaFieldController;
use Modules\General\Http\Controllers\SiteSettingController;
use Modules\General\Http\Controllers\StaticOptionController;
use Modules\General\Http\Controllers\LoyaltyPointController;
use Modules\General\Http\Controllers\LoyaltyTransactionController;
use Modules\General\Http\Controllers\NotificationController;
use Modules\General\Http\Controllers\FaqController;
use Modules\General\Http\Controllers\FollowController;
use Modules\General\Http\Controllers\MenuController;
use Modules\General\Http\Controllers\PageController;
use Modules\General\Http\Controllers\PaymentController;
use Modules\General\Http\Controllers\ContactUsController;
use Modules\General\Http\Controllers\PaymentGatewayController;

// admin routes
Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:api', 'role:superadmin|admin']], function () {
    Route::apiResource('loyalty-transactions', LoyaltyTransactionController::class);
    Route::apiResource('loyalty-points', LoyaltyPointController::class);
    Route::apiResource('site-settings', SiteSettingController::class);
    Route::apiResource('menus', MenuController::class);
    Route::apiResource('banners', BannerController::class);
    Route::apiResource('coupons', CouponController::class);
    Route::apiResource('static-options', StaticOptionController::class)->only(['index', 'store', 'update']);
    Route::apiResource('pages', PageController::class);
    Route::apiResource('payment-gateways', PaymentGatewayController::class);
});

// protected routes
Route::middleware(['auth:api'])->group(function () {
    Route::apiResource('invitations', InvitationController::class);
    Route::post('invitations/accept', [InvitationController::class, 'accept']);
    Route::apiResource('notifications', NotificationController::class);

    Route::apiResource('addresses', AddressController::class);
    Route::apiResource('currencies', CurrencyController::class)->only(['index']);

    // Follow actions
    Route::post('/follow', [FollowController::class, 'follow']);
    Route::post('/unfollow', [FollowController::class, 'unfollow']);
    Route::post('/follow/toggle', [FollowController::class, 'toggle']);

    // Follow lists
    Route::get('/followers/{type}/{id}', [FollowController::class, 'followers']);
    Route::get('/following/{type}/{id}', [FollowController::class, 'following']);

    // Suggestions and stats
    Route::get('/follow/suggestions', [FollowController::class, 'suggestions']);
    Route::get('/follow/stats/{type}/{id}', [FollowController::class, 'stats']);
});

Route::group(['prefix' => 'payment', 'as' => 'payment.'], function () {
    Route::post('process', [PaymentController::class, 'processPayment'])->name('process');
    Route::post('refund', [PaymentController::class, 'refund'])->name('refund');
    Route::get('gateways', [PaymentController::class, 'listGateways'])->name('gateways');
});

Route::get('/order/payment/success/{order}/{gateway?}', [OrderController::class, 'paymentSuccess'])->name('payment.success');
Route::get('/order/payment/cancel/{order}/{gateway?}', [OrderController::class, 'paymentCancel'])->name('payment.cancel');

// Public contact form submission
Route::post('contact-us', [ContactUsController::class, 'store'])->name('contact-us.store');

Route::group(['prefix' => 'public', 'as' => 'public.'], function () {
    Route::get('locations', [GeoController::class, 'index'])->name('locations');
    Route::apiResource('faqs', FaqController::class)->only(['index']);
    Route::get('menus', [MenuController::class, 'getMenus']);
    Route::apiResource('addresses', AddressController::class);
    Route::apiResource('site-settings', SiteSettingController::class);
});

// Pages Routes
Route::apiResource('pages', PageController::class)->only('show');

// public routes
Route::apiResource('meta-fields', MetaFieldController::class);

// Coupons
// Public routes
Route::prefix('coupons')->group(function () {
    Route::apiResource('/', CouponController::class);
    Route::post('/validate', [CouponController::class, 'validate']);
    Route::post('/apply', [CouponController::class, 'apply']);
    Route::post('/remove', [CouponController::class, 'remove']);
    Route::get('/my-coupons', [CouponController::class, 'userCoupons']);
});

// Admin routes
// Route::middleware(['auth:api', 'admin'])->prefix('admin/coupons')->group(function () {
//     Route::get('/', [CouponController::class, 'index']);
//     Route::post('/', [CouponController::class, 'store']);
//     Route::get('/statistics', [CouponController::class, 'statistics']);
//     Route::get('/generate-code', [CouponController::class, 'generateCode']);
//     Route::get('/{coupon}', [CouponController::class, 'show']);
//     Route::put('/{coupon}', [CouponController::class, 'update']);
//     Route::delete('/{coupon}', [CouponController::class, 'destroy']);
//     Route::patch('/{coupon}/toggle-status', [CouponController::class, 'toggleStatus']);
// });
