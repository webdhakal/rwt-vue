<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Http\Controllers\WishlistController;
use Modules\Ecommerce\Http\Controllers\CartController;
use Modules\Ecommerce\Http\Controllers\ProductController;
use Modules\Ecommerce\Http\Controllers\BrandController;
use Modules\Ecommerce\Http\Controllers\CategoryController;
use Modules\Ecommerce\Http\Controllers\ProductAttributeController;
use Modules\Ecommerce\Http\Controllers\ColorController;
use Modules\Ecommerce\Http\Controllers\SizeController;
use Modules\Ecommerce\Http\Controllers\BadgeController;
use Modules\Ecommerce\Http\Controllers\UnitController;
use Modules\Ecommerce\Http\Controllers\ProductVariantController;
use Modules\Ecommerce\Http\Controllers\RefundReasonController;
use Modules\Ecommerce\Http\Controllers\ProductRefundController;
use Modules\Ecommerce\Http\Controllers\DeliveryOptionController;
use Modules\Ecommerce\Http\Controllers\OrderController;

// Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
//     Route::resource('products', ProductController::class);
//     Route::resource('products.variants', ProductVariantController::class);

//     Route::resource('orders', OrderController::class);

//     Route::group(['as' => 'attributes.'], function () {
//         Route::resource('brands', BrandController::class);
//         Route::resource('categories', CategoryController::class);
//         Route::resource('product-attributes', ProductAttributeController::class);
//         Route::resource('colors', ColorController::class);
//         Route::resource('sizes', SizeController::class);
//         Route::resource('badges', BadgeController::class);
//         Route::resource('units', UnitController::class);
//         Route::resource('refund-reasons', RefundReasonController::class);
//         Route::resource('product-refunds', ProductRefundController::class);
//         Route::resource('delivery-options', DeliveryOptionController::class);
//     });
// });
