<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Backend\FileController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Backend\SettingController as BackendSettingController;
use App\Http\Controllers\Backend\ImageController;
use App\Http\Controllers\Admin\AreaGroupController;
use App\Http\Controllers\Admin\CreditAccountController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\MediaController;
use App\Http\Controllers\MediaDownloadController;
use App\Services\Auth\TokenService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\View;
use Modules\Admin\Entities\User;
use Modules\Admin\Http\Controllers\InternalUserController;
use Modules\Admin\Http\Controllers\RegisteredUserController;
use Modules\Admin\Http\Controllers\UserController;
use Modules\Ecommerce\Http\Controllers\BrandController;
use Modules\Ecommerce\Http\Controllers\CategoryController;
use Modules\Ecommerce\Http\Controllers\InventoryController;
use Modules\Ecommerce\Http\Controllers\OrderController;
use Modules\Ecommerce\Http\Controllers\AttributeController;
use Modules\Ecommerce\Http\Controllers\InventoryHistoryController;
use Modules\Ecommerce\Http\Controllers\ProductController;
use Modules\Ecommerce\Http\Controllers\ProductVariantController;
use Modules\Ecommerce\Http\Controllers\ShippingChargeController;
use Modules\Ecommerce\Http\Controllers\ShippingClassController;
use Modules\General\Http\Controllers\AddressController;
use Modules\General\Http\Controllers\BlogController;
use Modules\General\Http\Controllers\CsvImportController;
use Modules\General\Http\Controllers\GeoController;
use Modules\General\Http\Controllers\PageController;
use Modules\General\Http\Controllers\PageSectionController;
use Modules\General\Http\Controllers\SectionController;
use Modules\General\Http\Controllers\SiteSettingController;
use Modules\General\Http\Controllers\StaticOptionController;
use Modules\General\Http\Controllers\WalletController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

require __DIR__ . '/auth.php';
require_once __DIR__ . '/extra.php';


// log viewer
Route::get('logs', [\Rap2hpoutre\LaravelLogViewer\LogViewerController::class, 'index']);

// ckeditor
Route::post('upload/uploads/image', [FileController::class, 'uploadImage'])->name('upload.ckeditor.image')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);
Route::post('upload/uploads/remove/image', [FileController::class, 'removeImage'])->name('upload.image.remove')->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class]);;
Route::get('/uploads/image/{fileName?}', [FileController::class, 'getImage'])->name('storage.image');

Route::middleware(['auth'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('admin-token', [AuthController::class, 'generateAdminApiToken'])->name('admin-token');

    Route::get('redirect-to-dashboard/{identifier}', function (string $identifier, TokenService $tokenService) {
        // First try UUID, then try ID
        $user = User::query()
            ->where('uuid', $identifier)
            ->first();

        if (!$user) {
            $user = User::query()
                ->where('id', $identifier)
                ->first();
        }

        if (!$user) {
            abort(404, 'User not found');
        }

        $tokens = $tokenService->generateTokens($user);

        $frontendUrl = config('app.front_url') ?? env('FRONT_URL') ?? config('app.url');
        $loginUrl = rtrim($frontendUrl ?? '', '/') . '/login?token=' . urlencode($tokens['accessToken']);

        return redirect()->away($loginUrl);
    })->middleware(['role:superadmin'])->name('redirect-to-dashboard');

    // FOR SUPERADMIN
    Route::group(['prefix' => 'admin', 'as' => 'admin.', 'middleware' => ['auth', 'role:superadmin']], function () {
        Route::resource('registered-users', RegisteredUserController::class);
        Route::resource('internal-users', InternalUserController::class);
    });

    // FOR ADMIN
    Route::group(['prefix' => 'admin', 'as' => 'admin.', 'role:admin'], function () {
        Route::resource('brands', BrandController::class);
        Route::resource('products', ProductController::class);
        Route::post('bulk-product-variants', [ProductVariantController::class, 'bulkUpdate'])->name('variants.bulk-update');

        Route::resource('stock-levels', InventoryController::class);
        Route::resource('stock-histories', InventoryHistoryController::class);

        Route::resource('product-reviews', ProductController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('product-attributes', AttributeController::class);
        Route::delete('product-attributes/values/{id}', [AttributeController::class, 'destroyAttributeValue'])->name('attribute-values.destroy');

        Route::resource('orders', OrderController::class);
        Route::post('complete-delivery/{order}', [OrderController::class, 'completeDelivery'])->name('orders.complete-delivery');

        Route::resource('blogs', BlogController::class);

        Route::resource('locations', GeoController::class);
        Route::resource('static-options', StaticOptionController::class);
        Route::resource('shipping-charges', ShippingChargeController::class);
        Route::resource('credit-accounts', CreditAccountController::class);

        // CSV File Handling
        Route::post('import/csv', [CsvImportController::class, 'import'])->name('csv.import');
        Route::get('import/csv/history', [CsvImportController::class, 'history'])->name('csv.history');
        Route::get('/import/download/{media}', [CsvImportController::class, 'download'])->name('csv.download');

        Route::post('/products/export', [CsvImportController::class, 'exportProductAsync'])->name('products.export');
        Route::get('/products/export/check', [CsvImportController::class, 'checkExport'])->name('products.export.check');

        // PAGES  
        Route::resource('pages', PageController::class);
        Route::resource('page-sections', PageSectionController::class);
        Route::resource('sections', SectionController::class);

        // Settings
        Route::resource('site-settings', SiteSettingController::class)->only(['index', 'update']);

        Route::get('/settings', [BackendSettingController::class, 'index'])->name('setting');
        Route::post('/setting/store/image', [BackendSettingController::class, 'storeImage'])->name('setting.store.image');
        Route::post('/setting/store/info', [BackendSettingController::class, 'storeInfo'])->name('setting.store.info');
    });

    Route::group([], function () {
        // Route::get('/product', [ProductController::class, 'index'])->name('product');
        // Route::get('/product/details/{id}', [ProductController::class, 'show'])->name('admin.products.show');
        // Route::get('/product/stock', [ProductController::class, 'stockIndex'])->name('stocks');
        // Route::get('/product/stock/{id}', [ProductController::class, 'stockHistory'])->name('stocks.history');
        // Route::get('/product/labels/', [ProductController::class, 'labels_print'])
        //     ->name('product.labels.print');
        // Route::get('/product/detail/json', [ProductController::class, 'getProductDetails'])
        //     ->name('admin.products.show.json');

        // Route::get('/product/list/json', [ProductController::class, 'getProductList'])
        //     ->name('product.list.json');

        // Route::get('/product/import', [ProductController::class, 'bulk_import'])->name('product.import.index');
        // Route::post(
        //     '/product/import',
        //     [ProductController::class, 'storeBulkImport']
        // )->name('product.import.finalize');

        // Route::get('/product/create', [ProductController::class, 'create'])->name('product.create');
        // Route::get('/product/edit/{id}', [ProductController::class, 'edit'])->name('product.edit');
        // Route::post(
        //     '/product/store',
        //     [ProductController::class, 'store']
        // )->name('product.store');
        // Route::post(
        //     '/product/update/{id}',
        //     [ProductController::class, 'update']
        // )->name('product.update');
        // Route::patch('/product/stock', [ProductController::class, 'updateStock'])->name('product.stock.update');
        // Route::get(
        //     '/product/reviews',
        //     [\App\Http\Controllers\Admin\ReviewController::class, 'index']
        // )->name('product.reviews');
        // Route::get(
        //     '/product/reviews/details/{id}',
        //     [\App\Http\Controllers\Admin\ReviewController::class, 'details']
        // )->name('product.reviews.details');
        // Route::put('product/reviews/status', [\App\Http\Controllers\Admin\ReviewController::class, 'status'])
        //     ->name('product.reviews.status');


        // Route::get('/categories', [CategoryController::class, 'index'])->name('product.categories');
        // Route::get('/categories/create', [CategoryController::class, 'create'])->name('categories.create');
        // Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        // Route::get('/categories/{category}', [CategoryController::class, 'show'])->name('categories.show');
        // Route::get('/categories/{category}/edit', [CategoryController::class, 'edit'])->name('categories.edit');
        // Route::post('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        // Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');

        Route::put(
            'categories/assign/product',
            [CategoryController::class, 'assignProduct']
        )->name('categories.assign.product');

        // Route::resource('/product/attributes', AttributeController::class, [
        //     'as' => 'product'
        // ])->only(['index', 'store', 'update', 'destroy']);
        // Route::delete(
        //     '/product/attributes/attribute_values/{value_id}/delete',
        //     [AttributeController::class, 'attributeValueDestroy']
        // )->name('product.attribute.values.destroy');
    });

    // Route::group([], function () {
    //     Route::get('delivery/locations', [AreaGroupController::class, 'index'])
    //         ->name('delivery.locations.index');
    //     Route::post('delivery/locations/city/add', [AreaGroupController::class, 'addCity'])
    //         ->name('delivery.locations.addCity');
    //     Route::post('delivery/locations/area', [AreaGroupController::class, 'addArea'])
    //         ->name('delivery.locations.addArea');
    //     Route::put('delivery/locations/groups', [AreaGroupController::class, 'storeOrUpdateGroup'])
    //         ->name('delivery.locations.updateAreaGroup');
    //     Route::delete('delivery/locations/{id}/groups', [AreaGroupController::class, 'delete'])
    //         ->name('delivery.locations.removeAreaGroup');
    //     Route::put('delivery/locations/status', [AreaGroupController::class, 'status'])
    //         ->name('delivery.locations.updateStatus');
    //     Route::post(
    //         'delivery/locations/bulk/status',
    //         [AreaGroupController::class, 'status_store']
    //     )->name('locations.status.store');
    // });

    // Route::group([], function () {
    //     // for settings
    //     Route::get('/settings', [SettingController::class, 'index'])->name('setting');
    //     Route::post('/setting/store/image', [SettingController::class, 'storeImage'])->name('setting.store.image');
    //     Route::post('/setting/store/info', [SettingController::class, 'storeInfo'])->name('setting.store.info');
    //     Route::post(
    //         '/setting/generate/webhook',
    //         [SettingController::class, 'generate_webhook']
    //     )->name('setting.generate.webhook');
    // });

    // // for user
    // Route::get('/users', [UserController::class, 'index'])->name('users');
    // Route::post('/users', [UserController::class, 'store'])->name('users.store');
    // Route::post('/users/{user}', [UserController::class, 'update'])->name('users.update');
    // Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.delete');
});

Route::get('/image/{path}/{name}', [ImageController::class, 'show'])->name('image.show');
Route::get('product/image/{fileName?}', [FileController::class, 'getProductImage'])->name('product.image');
Route::get('category/image/{fileName?}', [FileController::class, 'getCatImage'])
    ->name('category.image');


Route::get('/media/download/{media}', [MediaDownloadController::class, 'download'])->name('media.download');
Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
