<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\CompanyController;
use Modules\Admin\Http\Controllers\UserController;
use Modules\General\Http\Controllers\WalletController;

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth', 'role:superadmin|admin']], function () {
    Route::post('get-wallet-for-user', [WalletController::class, 'getWalletForUser'])->name('get-wallet-for-user');

    Route::apiResource('companies', CompanyController::class);
});
