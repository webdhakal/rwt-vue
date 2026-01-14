<?php

namespace Modules\Ecommerce\Repositories;

use Modules\Ecommerce\Interfaces\CartRepositoryInterface;
use Modules\Ecommerce\Entities\Cart;
use Modules\Ecommerce\Entities\CartItem;
use App\Base\BaseRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;

class CartRepository extends BaseRepository implements CartRepositoryInterface
{
    public function __construct(Cart $model)
    {
        parent::__construct($model);
    }

    public function store($request, ?array $other = []): Model
    {
        return DB::transaction(function () use ($request) {
            // Get or create cart for the user
            $cart = $this->model->firstOrCreate(
                ['user_id' => $request->user_id],
                ['total' => 0]
            );

            // Add or update cart item
            $cartItem = CartItem::updateOrCreate(
                [
                    'cart_id' => $cart->id,
                    'variant_id' => $request->variant_id
                ],
                [
                    'quantity' => $request->quantity ?? 1,
                    'price' => $request->price,
                    'total_price' => ($request->price * ($request->quantity ?? 1))
                ]
            );

            // Update cart total
            $this->updateCartTotal($cart);

            return $cart->load('items');
        });
    }

    protected function updateCartTotal($cart): void
    {
        $total = $cart->items()->sum(DB::raw('price * quantity'));
        $cart->update(['total' => $total]);
    }

    public function updateItem($request, $uuid): Model
    {
        $cartItem = CartItem::whereUuid($uuid)->first();
        $cartItem->update($request->all());
        $this->updateCartTotal($cartItem->cart);
        return $cartItem->cart;
    }

    public function clear()
    {
        $this->model->where('user_id', request()->auth->id)->delete();
    }

    public function destroy(string $id): bool
    {
        // find items inside cart item and delete
        $cartItem = CartItem::whereUuid($id)->first();
        if ($cartItem) {
            $cartItem->delete();
            return true;
        }
        return false;
    }
}
