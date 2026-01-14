<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Ecommerce\Entities\Order;

class AddressRequest extends FormRequest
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
                'addressable_type' => 'nullable',
                'addressable_id'   => 'nullable',
                'is_primary'       => 'sometimes|required',
                'phone'            => 'nullable',
                'email'            => 'nullable',
                'timezone'         => 'nullable',
                'address_line1'    => 'nullable',
                'address_line2'    => 'nullable',
                'landmark'         => 'nullable',
                'country'          => 'nullable',
                'country_id'       => 'nullable',
                'state'            => 'nullable',
                'state_id'         => 'nullable',
                'city'             => 'nullable',
                'city_id'          => 'nullable',
                'latitude'         => 'nullable',
                'longitude'        => 'nullable',
                'zip_code'         => 'nullable',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'addressable_type' => 'nullable',
                'addressable_id'   => 'nullable',
                'is_primary'       => 'sometimes|required',
                'phone'            => 'nullable',
                'email'            => 'nullable',
                'timezone'         => 'nullable',
                'address_line1'    => 'nullable',
                'address_line2'    => 'nullable',
                'landmark'         => 'nullable',
                'country'          => 'nullable',
                'country_id'       => 'nullable',
                'state'            => 'nullable',
                'state_id'         => 'nullable',
                'city'             => 'nullable',
                'city_id'          => 'nullable',
                'latitude'         => 'nullable',
                'longitude'        => 'nullable',
                'zip_code'         => 'nullable',
            ];
        }

        return [];
    }

    public function prepareForValidation()
    {

        // replace key with appending _id
        $this->merge([
            'city_id'          => $this->city,
            'state_id'         => $this->state,
            'country_id'       => $this->country,
            // 'addressable_type' => get_class($this->auth),
            'addressable_type' => get_class($this->user()),
            // 'addressable_id'   => $this->auth->id,
            'addressable_id'   => $this->user()->id,
        ]);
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
