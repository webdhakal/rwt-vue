<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class ContactUsRequest extends FormRequest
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
            'name'    => 'Name',
            'email'   => 'Email',
            'phone'   => 'Phone',
            'subject' => 'Subject',
            'message' => 'Message',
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
                'name'    => 'required|string|max:150',
                'email'   => 'required|email:rfc,dns|max:255',
                'phone'   => 'nullable|string|max:50',
                'subject' => 'nullable|string|max:255',
                'message' => 'required|string|max:2000',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name'    => 'sometimes|required|string|max:150',
                'email'   => 'sometimes|required|email:rfc,dns|max:255',
                'phone'   => 'nullable|string|max:50',
                'subject' => 'nullable|string|max:255',
                'message' => 'sometimes|required|string|max:2000',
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
