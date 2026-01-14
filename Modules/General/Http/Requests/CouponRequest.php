<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\General\Entities\Coupon;

class CouponRequest extends FormRequest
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
        $couponId = Coupon::whereUuid($this->route('coupon'))->value('id');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('coupons', 'code')->ignore($couponId),
            ],
            'name'                    => 'required|string|max:255',
            'description'             => 'nullable|string|max:1000',
            'type'                    => 'required|in:fixed,percentage,free_shipping',
            'value'                   => 'required|numeric|min:0',
            'min_order_amount'        => 'nullable|numeric|min:0',
            'max_discount_amount'     => 'nullable|numeric|min:0',
            'usage_limit'             => 'nullable|integer|min:1',
            'usage_limit_per_user'    => 'nullable|integer|min:1',
            'starts_at'               => 'nullable|date',
            'expires_at'              => 'nullable|date|after_or_equal:starts_at',
            'is_active'               => 'boolean',
            'first_order_only'        => 'boolean',
            'applicable_products'     => 'nullable|array',
            'applicable_products.*'   => 'integer|exists:products,id',
            'applicable_categories'   => 'nullable|array',
            'applicable_categories.*' => 'integer|exists:categories,id',
            'excluded_products'       => 'nullable|array',
            'excluded_products.*'     => 'integer|exists:products,id',
        ];
    }

    public function messages(): array
    {
        return [
            'code.unique'               => 'This coupon code already exists.',
            'type.in'                   => 'Invalid coupon type. Must be fixed, percentage, or free_shipping.',
            'expires_at.after_or_equal' => 'Expiry date must be after or equal to start date.',
        ];
    }
}
