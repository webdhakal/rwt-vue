<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\General\Rules\ExistsSensitive;

class ApplyCouponRequest extends FormRequest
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
            'code'         => 'Coupon code',
            'cart_total'   => 'Cart total',
            'variants'     => 'Variants',
            'variants.*'   => 'Variant',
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
            'code'         => ['required', 'string', new ExistsSensitive('coupons', 'code')],
            'cart_total'   => 'required|numeric',
            'variants'     => 'required|array',
            'variants.*'   => 'required|exists:product_variants,uuid',
        ];
    }

    public function messages(): array
    {
        return [
            'code.required'         => ':attribute is required.',
            'cart_total.required'   => ':attribute is required.',
            'variants.required'     => ':attribute is required.',
            'variants.*.required'   => ':attribute is required.',
        ];
    }
}
