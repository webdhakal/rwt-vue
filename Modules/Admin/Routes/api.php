<?php

use Illuminate\Support\Facades\Route;
use Modules\Admin\Http\Controllers\CompanyController;
use Modules\Admin\Http\Controllers\UserController;

Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth:api', 'role:superadmin|admin']], function () {
    Route::apiResource('users', UserController::class);
    Route::post('switch-company/{company}', [CompanyController::class, 'switchCompany']);
});

Route::group(['middleware' => ['auth:api']], function () {
    Route::post('switch-company/{company}', [CompanyController::class, 'switchCompany']);
    Route::apiResource('users', UserController::class);
    Route::post('assign-to-company', [CompanyController::class, 'assignToCompany']);
    Route::get('get-sites', [UserController::class, 'getSites']);
});

Route::group(['middleware' => ['auth:api']], function () {
    Route::apiResource('companies', CompanyController::class);
    Route::get('my-sites', [CompanyController::class, 'mySites'])->name('my-sites');
});
