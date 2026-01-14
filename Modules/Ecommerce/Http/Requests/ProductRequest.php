<?php

namespace Modules\Ecommerce\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Modules\Ecommerce\Entities\Brand;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Color;
use Modules\Ecommerce\Entities\Size;
use Modules\Ecommerce\Enums\ProductStatusEnum;
use App\Exceptions\CustomValidationException;
use Illuminate\Contracts\Validation\Validator;

class ProductRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        // Base rules for both create and update
        $rules = [
            'name'                               => 'required|string|max:255',
            'status'                             => 'nullable|in:' . valid_enum(ProductStatusEnum::class),
            'brand_id'                           => 'nullable|exists:brands,id',
            'summary'                            => 'nullable|string|max:500',
            'description'                        => 'nullable',
            'specifications'                     => 'nullable|array',
            'features'                           => 'nullable|array',
            // 'files.*'                            => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
            'files.*'                            => 'nullable|max:4096',
            'tags'                               => 'nullable|array',
            'has_variant'                        => 'sometimes|nullable',
            'category_ids.*'                     => 'nullable|exists:categories,id',
            'relation.variants'                  => 'nullable|array',
            'relation.variants.*.size'           => 'nullable|exists:sizes,uuid',
            'relation.variants.*.color'          => 'nullable|exists:colors,uuid',
            'relation.variants.*.previous_price' => 'nullable|numeric|min:0',
            'relation.variants.*.base_price'     => 'nullable|numeric|min:0',
            'relation.variants.*.price'          => 'nullable|numeric|min:0',
            'relation.variants.*.stock'          => 'nullable|integer|min:0',
            'attributes.*.values'                => 'required_if:attributes.*.isChecked,true'
        ];

        // Override with sometimes for updates
        if ($this->method() === 'PUT' || $this->method() === 'PATCH') {
            foreach ($rules as $key => &$rule) {
                $rule = 'sometimes|' . (is_array($rule) ? implode('|', $rule) : $rule);
            }
        }

        return $rules;
    }

    protected function prepareForValidation(): void
    {
        // if ($this->has('acquired_stocks')) {
        //     $variants = collect($this->input('acquired_stocks'))
        //         ->map(function ($item) {
        //             return [
        //                 'stock' => $item['new_stock'] ?? 0,
        //             ];
        //         })
        //         ->values()
        //         ->toArray();

        //     $this->merge([
        //         'relation' => [
        //             'variants' => $variants,
        //         ],
        //     ]);
        // }
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function failedValidation(Validator $validator)
    {
        dd($validator);
    }

    /**
     * Get custom error messages for validation.
     */
    public function messages(): array
    {
        return [
            'files.*.max'                             => 'Each file must be less than 4 MB.',
            'files.*.mimes'                           => 'Only JPG, JPEG, PNG, and WEBP files are allowed.',
            'relation.variants.*.size.exists'         => 'The selected size does not exist.',
            'relation.variants.*.color.exists'        => 'The selected color does not exist.',
            'relation.variants.*.base_price.required' => 'The base price is required for each variant.',
            'relation.variants.*.stock.required'      => 'The stock is required for each variant.',
            'category_ids.*.exists'                   => 'The selected category does not exist.',
            'brand_id.exists'                         => 'The selected brand does not exist.',
        ];
    }
}
