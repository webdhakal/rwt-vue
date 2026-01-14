<?php

namespace Modules\Ecommerce\Listeners;

use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Modules\Ecommerce\Events\ProductStockUpdateEvent;

class ProductStockUpdateListener
{
    /**
     * Create the event listener.
     */
    public function __construct() {}

    /**
     * Handle the event.
     */
    public function handle(ProductStockUpdateEvent $event): void
    {
        $event->product->load('branchProducts');
        if ($event->action === 'ADD') {
            $branchProduct = $event->product->branchProducts->where('branch_id', $event->branchId)->first();
            if ($branchProduct) {
                $branchProduct->stock += $event->quantity;
                $branchProduct->save();
            }
            $totalStock = $event->product->branchProducts()->sum('stock');
        } else {
            $branchProduct = $event->product->branchProducts->where('branch_id', $event->branchId)->first();
            if ($branchProduct) {
                $branchProduct->stock -= $event->quantity;
                $branchProduct->save();
            }
            $totalStock = $event->product->branchProducts()->sum('stock');
        }
        $event->product->stock = $totalStock;
        $event->product->save();
    }
}
