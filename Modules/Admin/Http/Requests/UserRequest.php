<?php

namespace Modules\Admin\Http\Requests;

// use App\Exceptions\CustomValidationException;
// use Illuminate\Contracts\Validation\Validator;

use App\Enums\UserRoleEnum;
use App\Rules\EmailOrPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Modules\Admin\Entities\Company;
use Modules\Admin\Entities\User;

class UserRequest extends FormRequest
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
            'role'             => 'Role',
            'email'            => 'Email',
            'name'             => 'Name',
            'first_name'       => 'First Name',
            'last_name'        => 'Last Name',
            'phone'            => 'Phone',
            'relation.address' => 'Address',
            'password'         => 'Password',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $userId = request()->auth?->id;

        if ($this->isMethod('POST')) {
            return [
                'email'            => ['required', new EmailOrPhone('email', $userId)],
                'phone'            => ['required', new EmailOrPhone('phone', $userId)],
                'name'             => 'sometimes|required_if:first_name,null|required_if:last_name,null',
                'first_name'       => 'sometimes|required_if:name,null',
                'last_name'        => 'sometimes|required_if:name,null',
                'phone'            => 'sometimes|required',
                'password'         => 'sometimes',
                'confirm_password' => 'sometimes|same:password',
                'roles'            => 'sometimes|array',
                'roles.*'          => 'sometimes|exists:roles,name',
                'permissions'      => 'sometimes|array',
                'permissions.*'    => 'sometimes|exists:permissions,name',
                'sites'            => 'sometimes|array',
                'sites.*'          => 'sometimes|exists:companies,id',
            ];
        }

        if ($this->isMethod('PUT') || $this->isMethod('PATCH')) {
            $route = $this->route('registered_user') ?? $this->route('internal_user') ?? $this->route('user');

            return [
                'email'            => 'sometimes|required|unique:users,email,' . $route . ',uuid',
                'first_name'       => 'sometimes|required',
                'last_name'        => 'sometimes|required',
                'phone'            => 'sometimes|required',
                'roles'            => 'sometimes|array',
                'roles.*'          => 'sometimes|exists:roles,id',
                'permissions'      => 'sometimes|array',
                'permissions.*'    => 'sometimes|exists:permissions,id',
                'sites'            => 'sometimes',
                'sites.*'          => 'sometimes|exists:companies,id',
            ];
        }

        return [];
    }

    protected function prepareForValidation()
    {
        if ($this->sites) {
            $sites =  Company::whereIn('uuid', $this->sites)->pluck('id')->toArray();

            $this->merge([
                'sites'     => $sites
            ]);
        }
    }

    // public function failedValidation(Validator $validator)
    // {
    //     // throw new CustomValidationException($validator);
    // }

    public function messages(): array
    {
        return [
            'relation.address.required' => 'Address is required',
            'email.unique'              => 'Email already taken',
        ];
    }

    // public function withValidator($validator)
    // {
    //     $validator->after(function ($validator) {
    //         if ($this->isMethod('POST') && request()->auth) {
    //             $this->createGuestUser();
    //         }
    //     });
    // }

    public function createGuestUser()
    {
        // if relation has user then create user from here
        $user = User::updateOrCreate(
            [
                'email' => $this->email
            ],
            [
                'name'       => $this->name ?? explode('@', $this->email)[0],
                'first_name' => $this->first_name ?? null,
                'last_name'  => $this->last_name ?? null,
                'phone'      => $this->phone,
                'password'   => bcrypt('password123')
            ]
        );

        $this->merge([
            'user_id' => $user->id,
        ]);
    }
}
