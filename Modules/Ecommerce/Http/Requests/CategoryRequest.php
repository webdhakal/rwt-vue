<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Ecommerce\Entities\Category;

class CategoryRequest extends FormRequest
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
                'name'        => 'required|string|max:255|unique:categories,name',
                'slug'        => 'sometimes|string|unique:categories,slug',
                'description' => 'sometimes|string'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name'            => 'sometimes|required|string|max:255|unique:categories,name,' . $this->route('category') . ',uuid',
                'slug'            => 'sometimes|required|string|max:255|unique:categories,slug,' . $this->route('category') . ',uuid',
                'description'     => 'sometimes|required|string',
                'status'          => 'sometimes|required|boolean',
                'subCategories'   => 'sometimes|array'
            ];
        }

        return [];
    }

    public function prepareForValidation()
    {
        // if (in_array($this->method(), ['PUT', 'PATCH'])) {
        $subCategories = [];

        if ($this->has('subCategories')) {
            $currentCategoryId = $this->route('category');

            // Remove current category id if present
            $subCategories = array_values(
                array_filter($this->subCategories, fn($id) => $id !== $currentCategoryId)
            );

            $subCategories = Category::whereIn('uuid', $this->subCategories)->pluck('id')->toArray();
        }

        $this->merge([
            'subCategories' => $subCategories
        ]);
        // }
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
