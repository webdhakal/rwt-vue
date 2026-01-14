<?php

use App\Http\Controllers\Api\FrontController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TwoFactorController;
use Illuminate\Support\Facades\Route;
use Modules\General\Http\Controllers\PageController;
use Modules\General\Http\Controllers\StripeWebhookController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
// Route::get('/password-reset-otp', [AuthController::class, 'passwordResetOtp']);
Route::post('/verify-otp-for-password', [AuthController::class, 'verifyPasswordResetOtp']);
Route::post('/verify-otp', [AuthController::class, 'verifyOtp']);
Route::post('/resend-otp', [AuthController::class, 'resendOtp'])->name('resend.otp');

Route::post('/set-password', [AuthController::class, 'setPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);

Route::post('refresh-token', [AuthController::class, 'refreshToken'])->name('refresh-token');

// Stripe webhook (no auth required, signature validated instead)
Route::post('/webhooks/stripe', [StripeWebhookController::class, 'handle'])->name('stripe.webhook');
Route::get('/webhooks/stripe/health', [StripeWebhookController::class, 'health'])->name('stripe.webhook.health');
Route::post('/webhooks/stripe/retry-stuck', [StripeWebhookController::class, 'retryStuckPayments'])->name('stripe.webhook.retry');

// protected routes
Route::group(['middleware' => ['auth:api']], function () {
    Route::post('change-password', [AuthController::class, 'changePassword']);
    Route::post('update-profile', [AuthController::class, 'updateProfile']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('me', [AuthController::class, 'me']);

    // 2FA routes that require the user to be logged in
    Route::post('/two-factor-authentication', [TwoFactorController::class, 'enable']);
    Route::get('/two-factor-qr-code', [TwoFactorController::class, 'qrCode']);
    Route::post('/confirmed-two-factor-authentication', [TwoFactorController::class, 'confirm']);
});

Route::group(['prefix' => 'page'], function () {
    Route::get('home', [FrontController::class, 'home']);
    Route::get('product', [FrontController::class, 'product']);
});
