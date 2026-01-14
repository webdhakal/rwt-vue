<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Entities\ShippingCharge;
use Modules\Ecommerce\Http\Controllers\BadgeController;
use Modules\Ecommerce\Http\Controllers\BrandController;
use Modules\Ecommerce\Http\Controllers\CampaignController;
use Modules\Ecommerce\Http\Controllers\CartController;
use Modules\Ecommerce\Http\Controllers\CategoryController;
use Modules\Ecommerce\Http\Controllers\ProductController;
use Modules\Ecommerce\Http\Controllers\ColorController;
use Modules\Ecommerce\Http\Controllers\InventoryController;
use Modules\Ecommerce\Http\Controllers\InvoiceController;
use Modules\Ecommerce\Http\Controllers\ProductRefundController;
use Modules\Ecommerce\Http\Controllers\ProductVariantController;
use Modules\Ecommerce\Http\Controllers\RefundReasonController;
use Modules\Ecommerce\Http\Controllers\SizeController;
use Modules\Ecommerce\Http\Controllers\OrderController;
use Modules\Ecommerce\Http\Controllers\ProductAttributeController;
use Modules\Ecommerce\Http\Controllers\ProductReviewController;
use Modules\Ecommerce\Http\Controllers\ShippingChargeController;
use Modules\Ecommerce\Http\Controllers\ShippingClassController;
use Modules\Ecommerce\Http\Controllers\TagController;
use Modules\Ecommerce\Http\Controllers\TaxController;
use Modules\Ecommerce\Http\Controllers\TaxPolicyController;
use Modules\Ecommerce\Http\Controllers\UnitController;
use Modules\Ecommerce\Http\Controllers\WalletController;
use Modules\Ecommerce\Http\Controllers\WishlistController;
use Modules\General\Http\Controllers\BlogController;

// ROUTES FOR GUEST USERS
// require __DIR__ . '/guest.php';

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:api', 'role:superadmin|admin']], function () {
    Route::apiResource('brands', BrandController::class);
    Route::apiResource('badges', BadgeController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('products', ProductController::class);
    Route::apiResource('product-attributes', ProductAttributeController::class);
    Route::apiResource('campaigns', CampaignController::class);
    Route::apiResource('tags', TagController::class);
    Route::apiResource('tax-policies', TaxPolicyController::class);
    Route::apiResource('colors', ColorController::class);
    Route::apiResource('sizes', SizeController::class);
    Route::apiResource('products.variants', ProductVariantController::class);
    Route::apiResource('refund-reasons', RefundReasonController::class);
    Route::apiResource('product-refunds', ProductRefundController::class);
    Route::apiResource('orders', OrderController::class);
    Route::apiResource('inventories', InventoryController::class);
    Route::apiResource('inventories.history', InventoryController::class);
    Route::apiResource('shipping-classes', ShippingClassController::class);

    //product sky
    // Route::get('get-product-by-code/{code}', [ProductController::class, 'getProductBySku']);

    // Route::get('order-invoice/{orderId}', [InvoiceController::class, 'getInvoice']);
    // //download invoice
    // Route::get('invoice/{orderId}/pdf', [InvoiceController::class, 'generateInvoicePdf']);

    // //view invoice
    // Route::get('invoice/{orderId}/view', [InvoiceController::class, 'viewInvoicePdf']);
});

Route::middleware('auth:api')->group(function () {
    Route::apiResource('products', ProductController::class);
    Route::apiResource('categories', CategoryController::class);
    Route::apiResource('product-reviews', ProductReviewController::class);

    // wishlists
    Route::apiResource('wishlists', WishlistController::class)->except(['update']);
    Route::delete('/clear-wishlist', [WishlistController::class, 'clear']);

    // Route::apiResource('orders', OrderController::class);
    Route::post('orders-track', [OrderController::class, 'trackOrders']);
});

Route::group([], function () {
    Route::apiResource('orders', OrderController::class);

    // Stripe payment endpoints
    Route::post('orders/{id}/confirm-stripe-payment', [OrderController::class, 'confirmStripePayment']);
    Route::get('orders/{id}/payment-status', [OrderController::class, 'getPaymentStatus']);

    // Auth user carts
    Route::apiResource('carts', CartController::class)->except(['show']);
    Route::delete('/clear-cart', [CartController::class, 'clear']);
});

// handle guest carts or users carts
Route::group(['prefix' => 'guest'], function () {
    Route::apiResource('carts', CartController::class)->except(['show']);
    Route::delete('/clear-cart', [CartController::class, 'clear']);
});

Route::group(['prefix' => 'public', 'as' => 'public.'], function () {
    Route::apiResource('categories', CategoryController::class)->only(['index', 'show']);
    Route::apiResource('brands', BrandController::class)->only(['index', 'show']);
    Route::apiResource('product-attributes', ProductAttributeController::class)->only(['index', 'show']);
    Route::apiResource('tags', TagController::class)->only(['index', 'show']);
    Route::apiResource('units', UnitController::class)->only(['index', 'show']);
    Route::apiResource('colors', ColorController::class)->only(['index', 'show']);
    Route::apiResource('sizes', SizeController::class)->only(['index', 'show']);
    Route::apiResource('products', ProductController::class)->only(['index', 'show']);
    Route::apiResource('blogs', BlogController::class)->only(['index', 'show']);
    Route::apiResource('product-reviews', ProductReviewController::class);
    Route::get('product-sidebar', [ProductController::class, 'getSidebarHavingProducts']);
    Route::get('shipping-charges', [ShippingChargeController::class, 'index']);
});
