<?php

use Illuminate\Support\Facades\Route;
use Modules\General\Http\Controllers\PageController;
use Modules\General\Http\Controllers\PageSectionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

// Public routes
// Get homepage
Route::get('homepage', [PageController::class, 'index']);

// Get page by slug
Route::get('pages/slug/{slug}', [PageController::class, 'getBySlug']);

// Get published pages
Route::apiResource('pages', PageController::class);

// // Protected routes (add authentication middleware as needed)
// Route::group(['prefix' => 'admin', 'as' => 'admin.'], function () {
//     // Page CRUD operations
//     Route::post('pages', [PageController::class, 'store']);
//     Route::put('pages/{id}', [PageController::class, 'update']);
//     Route::delete('pages/{id}', [PageController::class, 'destroy']);
//     Route::post('pages/{id}/duplicate', [PageController::class, 'duplicate']);

//     // Page sections management
//     Route::get('pages/{pageId}/sections', [PageSectionController::class, 'index']);
//     Route::post('pages/{pageId}/sections', [PageSectionController::class, 'store']);
//     Route::get('pages/{pageId}/sections/{sectionId}', [PageSectionController::class, 'show']);
//     Route::put('pages/{pageId}/sections/{sectionId}', [PageSectionController::class, 'update']);
//     Route::delete('pages/{pageId}/sections/{sectionId}', [PageSectionController::class, 'destroy']);
//     Route::post('pages/{pageId}/sections/reorder', [PageSectionController::class, 'reorder']);
// });
