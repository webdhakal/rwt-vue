<?php

namespace Modules\General\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Modules\Admin\Entities\User;
use Modules\Admin\Enums\StatusIntegerEnum;
use Modules\General\Entities\Invitation;
use Modules\General\Enums\StatusStringEnum;

class InvitationRequest extends FormRequest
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
            'mode'     => 'Mode',
        ];
    }

    public function rules(): array
    {
        if ($this->isMethod('POST')) {
            return [
                'mode'        => 'required',
                'receivers'   => 'required|array',
                'sender_id'   => 'sometimes|exists:users,id'
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            return [
                'sender_id'   => 'sometimes|exists:users,id',
                'receivers'   => 'sometimes|array',
                'mode'        => 'sometimes|required',
                'status'      => 'required|string' . valid_enum(StatusStringEnum::class),
            ];
        }

        return [];
    }

    protected function prepareForValidation()
    {
        // converts array uuid to id
        $receivers = User::whereIn('uuid', $this->receivers)->pluck('id')->toArray();

        $this->merge([
            'sender_id'   => $this->auth->id,
            'receivers'   => $receivers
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
