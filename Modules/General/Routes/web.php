<?php

use Illuminate\Support\Facades\Route;
use Modules\General\Http\Controllers\BannerController;
use Modules\General\Http\Controllers\CouponController;
use Modules\General\Http\Controllers\PaymentController;

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:web', 'role:superadmin|admin']], function () {
    Route::resource('coupons', CouponController::class)->parameters(['coupon' => 'coupon:uuid']);
    Route::post('coupons/generate-code', [CouponController::class, 'generateCode'])->name('coupons.generate-code');
    Route::resource('banners', BannerController::class);
});

Route::group(['prefix' => 'payment', 'as' => 'payment.'], function () {
    Route::post('process', [PaymentController::class, 'processPayment'])->name('process');
    Route::post('refund', [PaymentController::class, 'refund'])->name('refund');
    Route::get('gateways', [PaymentController::class, 'listGateways'])->name('gateways');
});
