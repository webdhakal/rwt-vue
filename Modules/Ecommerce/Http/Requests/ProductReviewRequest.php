<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ProductReviewRequest extends FormRequest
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
            'relation.product' => 'Product',
            'relation.user'    => 'User',
            'rating'           => 'Rating',
            'comment'          => 'Comment',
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
                'relation.product' => 'required|exists:products,uuid',
                'relation.user'    => 'sometimes|exists:users,uuid',
                'rating'           => 'required|numeric|between:1,10',
                'comment'          => 'required|string|max:500',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'relation.product' => 'sometimes|required|exists:products,uuid',
                'relation.user'    => 'sometimes|required|exists:users,uuid',
                'rating'           => 'sometimes|required|numeric|between:1,10',
                'comment'          => 'sometimes|required|string|max:500',
            ];
        }

        return [];
    }

    protected function prepareForValidation(): void
    {
        if (!data_get($this->input(), 'relation.user') && request()->auth?->uuid) {
            $this->merge([
                'relation' => array_merge(
                    $this->input('relation', []),
                    ['user' => request()->auth->uuid]
                ),
            ]);
        }
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            'relation.product.required' => ':attribute is required',
            'relation.product.exists'   => ':attribute does not exist',
            'relation.user.required'    => ':attribute is required',
            'relation.user.exists'      => ':attribute does not exist',
            'rating.required'           => ':attribute is required',
            'rating.numeric'            => ':attribute must be a number',
            'rating.between'            => ':attribute must be between 1 and 10',
            'comment.required'          => ':attribute is required',
            'comment.string'            => ':attribute must be a string',
            'comment.max'               => ':attribute must be less than 500 characters',
        ];
    }
}
