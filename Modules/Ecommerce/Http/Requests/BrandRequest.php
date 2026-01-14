<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class BrandRequest extends FormRequest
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
                'name' => 'required'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name' => 'sometimes|required'
            ];
        }

        return [];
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
