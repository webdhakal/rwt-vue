<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Ecommerce\Classes\CartManager;
use Modules\Ecommerce\Http\Requests\CartRequest;
use Modules\Ecommerce\Transformers\CartCollection;
use Modules\Ecommerce\Transformers\CartResource;

class CartController extends Controller
{
    public function __construct(protected CartManager $cartManager) {}

    /**
     * Display the user's cart.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        $cart = $this->cartManager->getCart();
        $payload = new CartResource($cart);

        return $this->listResponse($payload);
    }

    /**
     * Create a new cart for the authenticated user.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function create(CartRequest $request)
    {
        $cart = $this->cartManager->addOrUpdateItem($request);
        if (isset($cart['status']) && $cart['status'] === false) {
            return $this->customErrorResponse($cart['message'], $cart['code']);
        }
        $payload = new CartResource($cart);

        return $this->createdResponse($payload);
    }

    // /**
    //  * Show a specific cart (not typically used with single cart per user).
    //  *
    //  * @param string $uuid
    //  * @return \Illuminate\Http\JsonResponse
    //  */
    // public function show(CartRequest $request, $id)
    // {
    //     $cart = $this->cartManager->getCart();

    //     if ($cart->id !== $request->cart_id) {
    //         return $this->exceptionResponse(__('Cart not found'), 404);
    //     }

    //     $payload = new CartResource($cart);

    //     return $this->showResponse($payload);
    // }

    /**
     * Add or update an item in the cart.
     *
     * @param CartRequest $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(CartRequest $request)
    {
        $cart = $this->cartManager->addOrUpdateItem($request);
        if (isset($cart['status']) && $cart['status'] === false) {
            return $this->customErrorResponse($cart['message'], $cart['code']);
        }

        if ($request->has('backorder_message')) {
            $this->setMessage($request->backorder_message);
        }

        $payload = new CartResource($cart);

        return $this->createdResponse($payload);
    }

    /**
     * Update an existing item in the cart.
     *
     * @param CartRequest $request
     * @param string $itemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(CartRequest $request, $itemId = null)
    {
        if (!$itemId) {
            $itemId = $request->cart_id;
        }

        $cart = $this->cartManager->addOrUpdateItem($request, $itemId);

        if ($request->has('backorder_message')) {
            $this->setMessage($request->backorder_message);
        }

        $payload = new CartResource($cart);

        return $this->updatedResponse($payload);
    }

    /**
     * Remove an item from the cart.
     *
     * @param string $itemId
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($itemId = null)
    {
        $cart = $this->cartManager->deleteItem($itemId);
        $this->setMessage(__('Cart item deleted successfully...'));
        $payload = new CartResource($cart);

        return $this->deletedResponse($payload);
    }

    /**
     * Clear the entire cart.
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function clear()
    {
        $this->cartManager->clearCart();
        $this->setMessage(__('Cart cleared successfully...'));
        return $this->deletedResponse();
    }
}
