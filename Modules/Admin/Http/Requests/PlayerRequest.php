<?php

namespace Modules\Admin\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Admin\Enums\StatusIntegerEnum;

class PlayerRequest extends FormRequest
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
                'first_name' => 'required|string|max:255|unique:players,first_name',
                'last_name' => 'required|string|max:255|unique:players,last_name',
                'email'  => 'required|email|max:255|unique:players,email',
                'phone'  => 'required|string|max:255|unique:players,phone'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'first_name' => 'sometimes|required|string|max:255|unique:players,first_name,' . $this->route('player') . ',uuid',
                'last_name'  => 'sometimes|required|string|max:255|unique:players,last_name,' . $this->route('player') . ',uuid',
                'email'      => 'sometimes|required|email|max:255|unique:players,email,' . $this->route('player') . ',uuid',
                'phone'      => 'sometimes|required|string|max:255|unique:players,phone,' . $this->route('player') . ',uuid',
                'status'     => 'sometimes|required|in:' . valid_enum(StatusIntegerEnum::class)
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
