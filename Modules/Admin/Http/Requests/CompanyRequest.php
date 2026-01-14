<?php

namespace Modules\Admin\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class CompanyRequest extends FormRequest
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
                'name'       => 'required|unique:companies,name',
                'email'      => 'sometimes|required|email|unique:companies,email',
                'phone'      => 'sometimes|required|unique:companies,phone',
                'abn_number' => 'sometimes|required|unique:companies,abn_number',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name'       => 'sometimes|required|unique:companies,name,' . $this->route('company') . ',uuid',
                'email'      => 'sometimes|required|email|unique:companies,email,' . $this->route('company') . ',uuid',
                'phone'      => 'sometimes|required|unique:companies,phone,' . $this->route('company') . ',uuid',
                'abn_number' => 'sometimes|required|unique:companies,abn_number,' . $this->route('company') . ',uuid',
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
