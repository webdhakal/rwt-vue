<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Inertia\Inertia;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Transformers\OrderCollection;

class DashboardController extends Controller
{
    public function index()
    {
        $orders = Order::orderBy('created_at', 'desc')->paginate(10);

        $productCounts = Product::count();

        $payload = [
            'orders'        => OrderCollection::make($orders),
            'productCounts' => $productCounts,
        ];

        return Inertia::render('Backend/Dashboard', $payload);
    }

    public function image($id, $path)
    {
        try {
            return response()->file(storage_path($path . DIRECTORY_SEPARATOR . $id));
        } catch (\Exception $exception) {
            abort('404');
        }
    }
}
