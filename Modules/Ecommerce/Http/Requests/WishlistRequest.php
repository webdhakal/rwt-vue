<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\Ecommerce\Entities\Wishlist;

class WishlistRequest extends FormRequest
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
            'product' => 'Product',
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
                'product' => 'required|exists:products,uuid'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'product' => 'sometimes|required|exists:products,uuid'
            ];
        }

        return [];
    }

    protected function prepareForValidation()
    {
        $authId = $this->user()->id;
        // $authId = $this->auth->id;

        $this->merge([
            'user_id' => $authId,
        ]);

        if ($this->product) {
            $product = Product::whereUuid($this->product)->first();
        }

        $this->merge([
            'product_id'  => $product->id ?? null,
        ]);
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            'product.required' => ':attribute is required',
            'product.exists'   => ':attribute does not exist'
        ];
    }
}
