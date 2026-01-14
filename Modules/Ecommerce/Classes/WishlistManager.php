<?php

namespace Modules\Ecommerce\Classes;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\Wishlist;
use Modules\Ecommerce\Entities\WishlistItem;

class WishlistManager
{
    protected $cacheKey;
    protected $cacheTTL = 60; // Cache TTL in minutes (e.g., 1 hour)

    public function __construct(protected $authId = null)
    {
        $this->authId = Auth::id();
        $this->cacheKey = 'wishlist_' . $this->authId;
    }

    // Create a new wishlist
    public function createWishlist()
    {
        $wishlist = Wishlist::create([
            'user_id' => $this->authId,
        ]);

        Cache::put($this->cacheKey, $wishlist->load('items'), $this->cacheTTL);
        return $wishlist;
    }

    // Read wishlist
    public function getWishlist()
    {
        return Cache::remember($this->cacheKey, $this->cacheTTL, function () {
            return Wishlist::with('items.product')->where('user_id', $this->authId)->first() ?? $this->createWishlist();
        });
    }

    public function createOrDeleteItems($request, $wishlistId = null)
    {
        $wishlist = $this->getWishlist() ?? Wishlist::whereUuid($wishlistId)->first();
        $product  = Product::whereUuid($request->product)->first();

        $existingItem = WishlistItem::where('wishlist_id', $wishlist->id)
            ->where('product_id', $product->id)
            ->first();

        if ($existingItem) {
            $existingItem->delete();
        } else {
            WishlistItem::create([
                'wishlist_id' => $wishlist->id,
                'product_id'  => $product->id
            ]);
        }

        $wishlist->load('items');
        Cache::put($this->cacheKey, $wishlist, $this->cacheTTL);

        return $wishlist;
    }


    // Read items
    public function getItems()
    {
        return $this->getWishlist()->items;
    }

    // Delete item
    public function deleteItem($uuid)
    {
        $wishlist = $this->getWishlist();
        $item = WishlistItem::whereUuid($uuid)->where('wishlist_id', $wishlist->id)->first();

        if ($item) {
            $item->delete();
            $wishlist->load('items');
            Cache::put($this->cacheKey, $wishlist, $this->cacheTTL);
        }

        return $wishlist;
    }

    // Delete wishlist
    public function clearWishlist()
    {
        $wishlist = $this->getWishlist();
        WishlistItem::where('wishlist_id', $wishlist->id)->delete();
        $wishlist->delete();
        Cache::forget($this->cacheKey);
    }
}
