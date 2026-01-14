<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class LoyaltyTransactionRequest extends FormRequest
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
            'points'      => 'Points',
            'description' => 'Description',
        ];
    }

    protected function prepareForValidation()
    {
        $this->merge([
            'loyaltyable_id'   => $this->auth->id,
            'loyaltyable_type' => get_class($this->auth),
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
                'points'      => 'required|integer',
                'description' => 'required|string',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'points'      => 'sometimes|required|integer',
                'description' => 'sometimes|required|string',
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
            'points.required'      => 'Points is required',
            'points.integer'       => 'Points must be an integer',
            'description.required' => 'Description is required',
        ];
    }
}
