<?php

namespace Modules\Ecommerce\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class DeliveryManRequest extends FormRequest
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
            'name'            => 'Name',
            'email'           => 'Email',
            'phone'           => 'Phone',
            'password'        => 'Password',
            'gender'          => 'Gender',
            'status'          => 'Status',
            'verify_token'    => 'Verify Token',
            'email_verified'  => 'Email Verified',
            'vehicle_type_id' => 'Vehicle Type',
            'custom_fields'   => 'Custom Fields',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'addable_type'    => get_class($this->auth_user),
            'addable_id'      => $this->auth_user->id,
            'updateable_type' => get_class($this->auth_user),
            'updateable_id'   => $this->auth_user->id
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'name'            => 'required|string|max:255',
                'email'           => 'required|email|max:255|unique:delivery_mans,email',
                'phone'           => 'required|string|max:255|unique:delivery_mans,phone',
                'password'        => 'required|string|max:255',
                'gender'          => 'required|string|max:255',
                'verify_token'    => 'nullable|string|max:255',
                'email_verified'  => 'nullable|boolean',
                'vehicle_type_id' => 'nullable|exists:vehicle_types,id',
                'custom_fields'   => 'nullable|array',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'name'            => 'sometimes|required|string|max:255',
                'email'           => 'sometimes|required|email|max:255|unique:delivery_mans,email,' . $this->route('delivery_man') . ',uuid',
                'phone'           => 'sometimes|required|string|max:255|unique:delivery_mans,phone,' . $this->route('delivery_man') . ',uuid',
                'password'        => 'sometimes|nullable|string|max:255',
                'gender'          => 'sometimes|required|string|max:255',
                'verify_token'    => 'sometimes|nullable|string|max:255',
                'email_verified'  => 'sometimes|nullable|boolean',
                'vehicle_type_id' => 'sometimes|nullable|exists:vehicle_types,id',
                'custom_fields'   => 'sometimes|nullable|array',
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
            'name.required'            => 'Name is required',
            'email.required'           => 'Email is required',
            'phone.required'           => 'Phone is required',
            'password.required'        => 'Password is required',
            'gender.required'          => 'Gender is required',
            'status.required'          => 'Status is required',
            'verify_token.required'    => 'Verify token is required',
            'email_verified.required'  => 'Email verified is required',
            'vehicle_type_id.required' => 'Vehicle type is required',
            'custom_fields.required'   => 'Custom fields is required',
        ];
    }
}
