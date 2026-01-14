<?php

namespace Modules\General\Http\Requests;

use App\Exceptions\CustomValidationException;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class SiteSettingRequest extends FormRequest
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
                //
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'site_name'        => 'required',
                'slogan'           => 'required',
                'social_links'     => 'required',
                'relation.address' => 'required|array',
                'email'            => 'required|array',
                'phone'            => 'required|array',
                'email.*.*'        => 'required|email|max:255',
                'phone.*.*'        => 'required'
            ];
        }

        return [];
    }

    public function failedValidation(Validator $validator)
    {
        // dd($validator);
        // throw new CustomValidationException($validator);
    }

    public function messages(): array
    {
        return [
            //
        ];
    }
}
