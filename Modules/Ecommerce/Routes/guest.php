<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Http\Controllers\GuestController;

Route::group(['prefix' => 'guest', 'as' => 'guest.'], function () {
    Route::get('/wishlist', [GuestController::class, 'viewWishlist'])->name('wishlist.view');
    Route::post('/wishlist', [GuestController::class, 'addToWishlist'])->name('wishlist.add');
    Route::delete('/wishlist/{uuid}', [GuestController::class, 'removeFromWishlist'])->name('wishlist.remove');

    Route::get('/cart', [GuestController::class, 'viewCart'])->name('cart.view');
    Route::post('/cart', [GuestController::class, 'addToCart'])->name('cart.add');
    Route::delete('/cart/{uuid}', [GuestController::class, 'removeFromCart'])->name('cart.remove');

    Route::post('/checkout', [GuestController::class, 'checkout'])->name('checkout');
    Route::get('/order/confirmation/{uuid}', [GuestController::class, 'orderConfirmation'])->name('order.confirmation');
});
