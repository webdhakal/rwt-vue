<?php

namespace Modules\Ecommerce\Http\Requests;

use App\Enums\UserRoleEnum;
use Modules\Ecommerce\Enums\PaymentStatusEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Modules\Admin\Entities\User;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\Ecommerce\Enums\OrderStatusEnum;
use Modules\Ecommerce\Enums\PaymentMethodEnum;

class OrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function attributes()
    {
        return [
            'orderable_type'                     => 'Orderable Type',
            'orderable_id'                       => 'Orderable ID',
            'relation.orderItems'                => 'Order Items',
            'relation.orderItems.*.variant'      => 'Order Items Variant',
            'relation.orderItems.*.quantity'     => 'Order Items Quantity',
            'relation.orderItems.*.unit_amount'  => 'Order Items Unit Amount',
            'relation.orderItems.*.total_amount' => 'Order Items Total Amount',

            'address'               => 'Address',
            'address.email'         => 'Email',
            'address.address_line1' => 'Address Line 1',
            'address.address_line2' => 'Address Line 2',
            'address.city'          => 'City',
            'address.state'         => 'State',
            'address.postal_code'   => 'Postal Code',
            'address.country'       => 'Country',
            'address.landmark'      => 'Landmark',

            'user.email'      => 'Email',
            'user.name'       => 'Full Name',
            'user.first_name' => 'First Name',
            'user.last_name'  => 'Last Name',
            'user.phone'      => 'Phone',
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     */
    public function rules(): array
    {
        $isUpdate = in_array($this->method(), ['PUT', 'PATCH']);
        $isAdmin  = $this->auth && $this->auth->hasRole(UserRoleEnum::superAdmin());
        $isGuest  = !$this->auth;

        if ($isAdmin) {
            return [
                'status' => 'sometimes|required|in:' . valid_enum(OrderStatusEnum::class)
            ];
        }

        // Common order item rules
        $itemRules = [
            'relation.orderItems'                => ($isUpdate ? 'sometimes' : 'required') . '|array|min:1',
            'relation.orderItems.*.variant'      => ($isUpdate ? 'sometimes' : 'required') . '|exists:product_variants,uuid',
            'relation.orderItems.*.quantity'     => ($isUpdate ? 'sometimes' : 'required') . '|integer|min:1',
            'relation.orderItems.*.unit_amount'  => ($isUpdate ? 'sometimes' : 'required') . '|numeric|min:0',
            'relation.orderItems.*.total_amount' => ($isUpdate ? 'sometimes' : 'required') . '|numeric|min:0',
        ];

        $addressRules = [
            'fromAddress'               => 'sometimes|array|exists:addresses,uuid',
            'addresses'                 => 'sometimes|array',
            'addresses.*.email'         => 'sometimes|email|max:255',
            'addresses.*.address_line1' => 'sometimes|string|max:255',
            'addresses.*.address_line2' => 'sometimes|nullable|string|max:255',
            'addresses.*.city'          => 'sometimes|string|max:255',
            'addresses.*.state'         => 'sometimes|nullable|string|max:255',
            'addresses.*.postal_code'   => 'sometimes|string|max:20',
            'addresses.*.country'       => 'sometimes|string|max:255',
            'addresses.*.landmark'      => 'sometimes|nullable|string|max:255',
        ];

        // Base rules for both create + update
        $baseRules = [
            'grand_total'        => ($isUpdate ? 'sometimes' : 'required') . '|numeric|gt:0',
            'payment_method'     => ($isUpdate ? 'sometimes' : 'required') . '|in:' . valid_enum(PaymentMethodEnum::class),
            'payment_status'     => 'sometimes|in:' . valid_enum(PaymentStatusEnum::class),
            'status'             => 'sometimes|in:' . valid_enum(OrderStatusEnum::class),
            'shipping_amount'    => 'sometimes|numeric|min:0',
            'shipping_method'    => 'sometimes|string',
            'notes'              => 'nullable',
            'discount_amount'    => 'sometimes|numeric|min:0',

            // Only for POST create
            'user'            => 'required_if:isGuest,true|nullable',
            'user.email' => [
                'required_if:isGuest,true',
                'email',
                'max:255',
            ],

            'user.phone' => [
                'required_if:isGuest,true',
                'string',
                'max:20',
            ],

            'user.name'       => 'sometimes|required_if:isGuest,true|string|max:255',
            'user.first_name' => 'sometimes|required_if:isGuest,true|string|max:255',
            'user.last_name'  => 'sometimes|required_if:isGuest,true|string|max:255',
        ];

        return array_merge($baseRules, $itemRules, $addressRules);
    }

    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if (!request()->auth && $this->has('user') && $this->isMethod('POST')) {
                $this->createGuestUser();
            }
        });
    }

    public function messages()
    {
        return [
            'relation.orderItems.*.variant.required'      => ':attribute is required',
            'relation.orderItems.*.quantity.required'     => ':attribute is required',
            'relation.orderItems.*.unit_amount.required'  => ':attribute is required',
            'relation.orderItems.*.total_amount.required' => ':attribute is required',
            'user.email.required'                         => ':attribute is required',
            'user.first_name.required'                    => ':attribute is required',
            'user.last_name.required'                     => ':attribute is required',
            'user.phone.required'                         => ':attribute is required',
            'address.required'                            => ':attribute is required',
            'address.email.required'                      => ':attribute is required',
            'address.address_line1.required'              => ':attribute is required',
            'address.city.required'                       => ':attribute is required',
            'address.postal_code.required'                => ':attribute is required',
            'address.country.required'                    => ':attribute is required',
            'address.landmark.required'                   => ':attribute is required',
        ];
    }

    public function createGuestUser()
    {
        $userData = $this->input('user');

        $user = User::updateOrCreate(
            [
                'email' => $userData['email'],
            ],
            [
                'name'       => $userData['name'] ?? explode('@', $userData['email'])[0],
                'first_name' => $userData['first_name'] ?? null,
                'last_name'  => $userData['last_name'] ?? null,
                'phone'      => $userData['phone'] ?? null,
                'password'   => User::where('email', $userData['email'])->exists()
                    ? User::where('email', $userData['email'])->value('password')
                    : bcrypt('password123'),
            ]
        );

        // merge user_id into request
        $this->merge([
            'user_id' => $user->id,
        ]);

        // remove nested user payload
        $this->replace(
            collect($this->all())->except('user')->toArray()
        );
    }
}
