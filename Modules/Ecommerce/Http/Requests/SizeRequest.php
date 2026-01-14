<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SizeRequest extends FormRequest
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
            'name'      => 'Name',
            'size_code' => 'Size Code',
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
                'name' => 'required|string|unique:sizes,name',
                'size_code' => 'required|string|unique:sizes,size_code',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name' => 'sometimes|required|string|unique:sizes,name,' . $this->route('size') . ',uuid',
                'size_code' => 'sometimes|required|string|unique:sizes,size_code,' . $this->route('size') . ',uuid',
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
            'name.required'      => ':attribute is required',
            'name.unique'        => ':attribute already exists',
            'size_code.required' => ':attribute is required',
            'size_code.unique'   => ':attribute already exists',
        ];
    }
}
