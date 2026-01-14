<?php

namespace Modules\Ecommerce\Classes;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\Ecommerce\Entities\Cart;
use Modules\Ecommerce\Entities\CartItem;
use Modules\Ecommerce\Entities\ProductVariant;
use Illuminate\Support\Str;

class CartManager
{
    protected $authId;
    protected $cacheKey;
    protected $cacheTTL = 60;
    protected $cartId;

    public function __construct()
    {
        $this->authId  = request()->auth?->id;

        if ($this->authId) {
            $this->cacheKey = "cart_{$this->authId}";
        }
    }

    /* ============================
       Resolve Cart (Guest + Auth)
    ============================== */
    public function getCart()
    {
        $this->cartId = request()->header('X-CART-ID') ? request()->header('X-CART-ID') : null;

        if ($this->cartId) {
            $this->cartId = Cart::whereUuid($this->cartId)->value('id');
        }

        // GUEST CART --------------------
        if (!$this->authId) {
            if ($this->cartId) {
                return Cart::with('items')
                    ->where('id', $this->cartId)
                    ->first();
            }

            return Cache::remember($this->cacheKey, $this->cacheTTL, function () {
                return Cart::firstOrCreate(
                    ['id' => $this->cartId],
                    [
                        'is_guest'   => true,
                        'expires_at' => now()->addMonth(),
                    ]
                )->load('items');
            });
        }

        // USERS CARTS --------------------
        if ($this->authId) {
            $this->cartId = Cart::where('user_id', $this->authId)->value('id');
        }

        // AUTH CART ---------------------
        return Cart::updateOrCreate(
            [
                'id'      => $this->cartId,
            ],
            [
                'user_id'   => $this->authId
            ]
        )->load('items');
    }

    /* ============================
       Add / Update Cart Item
    ============================== */
    public function addOrUpdateItem($request, $cartId = null)
    {
        $cart = $this->getCart();

        $variant = ProductVariant::find($request->variant_id);

        if (!$variant) {
            return ['message' => 'Variant not found', 'status' => false, 'code' => 404];
        }

        if ($cartId && ($request->isMethod('patch') || $request->isMethod('put'))) {
            // find the product id of this variant
            $productId = $variant->product_id;

            CartItem::where('cart_id', $cart->id)
                ->whereHas('variant', function ($q) use ($productId) {
                    $q->where('product_id', $productId);
                })
                ->where('variant_id', '!=', $variant->id) // keep only the new variant
                ->delete();
        }

        $quantity = !$cartId
            ? ($cart->items->where('variant_id', $variant->id)->first()->quantity ?? 0) + ($request->quantity ?? 1)
            : $request->quantity;

        $totalPrice = $quantity * (float) $variant->price;

        $saveForLater = request()->boolean('for_later');

        CartItem::updateOrCreate(
            [
                'cart_id' => $cart->id,
                'variant_id' => $variant->id
            ],
            [
                'quantity'    => $quantity,
                'price'       => $variant->price,
                'for_later'   => $saveForLater,
                'total_price' => $totalPrice,
            ]
        );

        $cart->load('items');

        $cart->total      = $cart->items->sum('total_price');
        $cart->expires_at = now()->addMonth();
        $cart->save();

        if ($this->authId) {
            Cache::put($this->cacheKey, $cart, $this->cacheTTL);
        }

        return $cart;
    }

    /* ============================
       Delete Cart Item
    ============================== */
    public function deleteItem($uuid)
    {
        $cart = $this->getCart();

        $item = CartItem::whereUuid($uuid)->where('cart_id', $cart->id)->first();
        if ($item) $item->delete();

        $cart->load('items');
        $cart->total = $cart->items->sum('total_price');
        $cart->save();

        if ($this->authId) {
            Cache::put($this->cacheKey, $cart, $this->cacheTTL);
        }

        return $cart;
    }

    public function deleteMultipleItem($uuids)
    {
        CartItem::whereIn('uuid', $uuids)->delete();
        return true;
    }

    /* ============================
       Clear Cart
    ============================== */
    public function clearCart()
    {
        $cart = $this->getCart();
        CartItem::where('cart_id', $cart->id)->delete();
        $cart->delete();

        Cache::forget($this->cacheKey);

        return true;
    }
}
