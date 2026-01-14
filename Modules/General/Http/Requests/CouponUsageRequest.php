<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CouponUsageRequest extends FormRequest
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
            //
        ];
    }

    // protected function prepareForValidation()
    // {
    // }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code'                     => 'required|string|max:50',
            'cart_total'               => 'required|numeric|min:0',
            'cart_items'               => 'nullable|array',
            'cart_items.*.product_id'  => 'required|integer',
            'cart_items.*.category_id' => 'nullable|integer',
            'cart_items.*.price'       => 'required|numeric|min:0',
            'cart_items.*.quantity'    => 'required|integer|min:1',
        ];
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            'code.required'               => 'Coupon code is required.',
            'cart_total.required'         => 'Cart total is required.',
            'cart_items.required'         => 'Cart items are required.',
            'cart_items.*.product_id.required' => 'Product ID is required.',
            'cart_items.*.price.required'  => 'Price is required.',
            'cart_items.*.quantity.required' => 'Quantity is required.',
        ];
    }
}
