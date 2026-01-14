<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Ecommerce\Entities\ProductVariant;

class ProductRefundRequest extends FormRequest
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
        if ($this->isMethod('POST')) {
            return [
                'variant'          => 'required|exists:product_variants,uuid',
                'refund_reason_id' => 'required|exists:refund_reasons,uuid'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                //
            ];
        }

        return [];
    }

    protected function prepareForValidation()
    {
        $productId = ProductVariant::where('uuid', $this->variant)->value('product_id');

        $this->merge([
            'product_id' => $productId,
            'variant_id' => $this->variant
        ]);
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            //
        ];
    }
}
