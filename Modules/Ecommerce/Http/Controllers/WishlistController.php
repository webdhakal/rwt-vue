<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Ecommerce\Classes\WishlistManager;
use Modules\Ecommerce\Http\Requests\WishlistRequest;
use Modules\Ecommerce\Transformers\WishlistResource;

class WishlistController extends Controller
{
    public function __construct(protected WishlistManager $wishlistManager) {}

    /**
     * Display the user's wishlist.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $wishlist = $this->wishlistManager->getWishlist();
        $payload = new WishlistResource($wishlist);

        return $this->listResponse($payload);
    }

    /**
     * Create a new wishlist for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create()
    {
        $wishlist = $this->wishlistManager->createWishlist();
        $payload = new WishlistResource($wishlist);

        return $this->createdResponse($payload);
    }

    /**
     * Show the user's wishlist (not typically used with single wishlist per user).
     *
     * @param string $uuid
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($uuid)
    {
        $wishlist = $this->wishlistManager->getWishlist();
        if ($wishlist->id !== $uuid) {
            return $this->exceptionResponse(__('Wishlist not found'), 404);
        }
        $payload = new WishlistResource($wishlist);

        return $this->showResponse($payload);
    }

    /**
     * Add or update an item in the wishlist.
     *
     * @param WishlistRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(WishlistRequest $request)
    {
        $wishlist = $this->wishlistManager->createOrDeleteItems($request);
        $payload = new WishlistResource($wishlist);

        return $this->createdResponse($payload);
    }

    /**
     * Remove an item from the wishlist.
     *
     * @param string $itemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($itemId)
    {
        $wishlist = $this->wishlistManager->deleteItem($itemId);
        $this->setMessage(__('Wishlist item deleted successfully...'));
        $payload = new WishlistResource($wishlist);

        return $this->deletedResponse($payload);
    }

    /**
     * Clear the entire wishlist.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear()
    {
        $this->wishlistManager->clearWishlist();
        $this->setMessage(__('Wishlist cleared successfully...'));
        return $this->deletedResponse();
    }
}
