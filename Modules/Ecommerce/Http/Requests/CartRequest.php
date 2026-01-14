<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;

use App\Exceptions\CustomValidationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Ecommerce\Entities\Cart;
use Modules\Ecommerce\Entities\CartItem;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\ProductVariant;

class CartRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function attributes(): array
    {
        return [
            'variant'  => 'Product Variant',
            'quantity' => 'Quantity',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'variant'  => 'required|exists:product_variants,uuid',
                'quantity' => 'sometimes|required|numeric',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'variant'  => 'required|exists:product_variants,uuid',
                'quantity' => 'sometimes|required|numeric',
            ];
        }

        return [];
    }

    protected function prepareForValidation()
    {
        // get from header
        $cartIdFromHeader = request()->header('X-CART-ID');

        $authId = $this->auth?->id;
        $isGuest = !$authId || $cartIdFromHeader; // if cart_id is provided, it's a guest cart

        $this->merge([
            'user_id' => $authId,
        ]);

        $cartId = $isGuest
            ? Cart::whereIn('uuid', [$cartIdFromHeader, $this->cart])->value('id')
            : Cart::where('user_id', $authId)->value('id');

        if (!$this->variant) {
            $this->merge([
                'cart_id' => $cartIdFromHeader,
            ]);

            return;
        }

        $variant = ProductVariant::whereUuid($this->variant)->first();

        // Get existing quantity in cart (if any)
        $existingQuantity = CartItem::where('cart_id', $cartId)
            ->where('variant_id', $variant->id)
            ->value('quantity') ?? 0;

        // Total quantity requested (existing + new)
        $totalRequested = $existingQuantity + (int) $this->quantity;

        if (!$variant->is_backorder) {
            throw new CustomValidationException([
                'variant' => 'This product is currently out of stock and backorders are not available. Please contact the administrator for assistance.'
            ]);
        }

        if ($variant->is_backorder && $totalRequested > $variant->stock) {
            $this->merge([
                'backorder_message' => "You’re all set! Less units/stocks are available now. Any remaining items will be backordered and we’ll notify you once they’re ready."
            ]);
        }

        $this->merge([
            'cart_id'    => $cartId,
            'variant_id' => $variant->id ?? null,
            'price'      => $variant->price ?? null,
        ]);
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            'variant.required'  => 'Product Variant is required',
            'variant.exists'    => 'Product Variant does not exist',
            'quantity.required' => 'Quantity is required',
            'quantity.numeric'  => 'Quantity must be a number',
        ];
    }
}
