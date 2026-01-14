<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ColorRequest extends FormRequest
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
            'name'       => 'Name',
            'color_code' => 'Color Code',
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
                'name'       => 'required|string|unique:colors,name',
                'color_code' => 'required|string|unique:colors,color_code',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name'       => 'sometimes|required|string|unique:colors,name,' . $this->route('color') . ',uuid',
                'color_code' => 'sometimes|required|string|unique:colors,color_code,' . $this->route('color') . ',uuid',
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
            'name.required'       => 'Name is required',
            'name.unique'         => 'Name already exists',
            'color_code.required' => 'Color Code is required',
            'color_code.unique'   => 'Color Code already exists',
        ];
    }
}
