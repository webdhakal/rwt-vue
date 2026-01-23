<?php

namespace Modules\Ecommerce\Listeners;

use Modules\Ecommerce\Events\InventoryUpdatedEvent;
use Modules\Ecommerce\Entities\Inventory;

class UpdateInventoryListener
{
    public function __construct() {}

    public function handle(InventoryUpdatedEvent $event)
    {
        // $branchData = $product->branchProducts ?? [];
        $productVariant = $event->productVariant;
        $action         = $event->action;
        $quantity       = $event->quantity ?? $productVariant->stock;

        $this->updateInventory($productVariant, $branchId ?? null, $quantity, $action);
    }

    private function updateInventory($productVariant, $branchId, $quantity, $action)
    {
        $inventory = Inventory::query()
            ->where('product_id', $productVariant->product_id)
            ->where('variant_id', $productVariant->id);

        if (!$inventory) return false;

        $inventory = $inventory->first();

        if (!$inventory && $action === 'Add Product') {
            $inventory = new Inventory();
            $inventory->stock_count = $quantity;
            $inventory->product_id = $productVariant->product_id;
            $inventory->variant_id = $productVariant->id;
            $inventory->save();

            $inventory->inventoryHistory()->create([
                'modes'    => $action,
                'quantity' => $quantity ?? 1,
                'price'    => $productVariant->price,
            ]);

            return;
        }

        switch ($action) {
            case 'Add Product':
                $inventory->increment('stock_count', $quantity);
                break;

            case 'Update Product':
                $inventory->stock_count = $quantity;
                break;

            case 'Delete Product':
                $inventory->delete();
                return;

            case 'Order Placed':
                if ($inventory && $inventory->stock_count >= $quantity) {
                    $inventory->stock_count -= $quantity;
                    $inventory->sold_count  += $quantity;

                    // decrement stock count from variant
                    $inventory->productVariant()->decrement('stock', $quantity);
                } else {
                    // throw new \Exception("Not enough stock in branch {$branchId} to place the order.");
                    return;
                }
                break;

            case 'Order Updated':
                $inventory->stock_count += $quantity;
                $inventory->sold_count   = max(0, $inventory->sold_count - $quantity);
                $inventory->productVariant()->increment('stock', $quantity);
                break;

            case 'Product Refund':
                $inventory->stock_count += $quantity;
                $inventory->sold_count   = max(0, $inventory->sold_count - $quantity);
                $inventory->productVariant()->increment('stock', $quantity);
                break;
        }

        // $inventory->modes = $action;
        $inventory->save();

        $inventory->inventoryHistory()->create([
            'modes'    => $action,
            'quantity' => $quantity ?? 1,
            'price'    => $price ?? 0,
        ]);
    }
}
