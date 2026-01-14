<?php

namespace App\Http\Resources;

use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Http\Request;

class AuthUserResource extends JsonResource
{
    public static $wrap = false;

    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'                => $this->uuid,
            'initials'          => $this->initials,
            'first_name'        => $this->first_name,
            'last_name'         => $this->last_name,
            'name'              => $this->fullname,
            'email'             => $this->email,
            'phone'             => $this->phone,
            'email_verified_at' => $this->email_verified_at,
            'address'           => $this->address,

            // 'address' => $this->address
            // 'roles'             => $this->getRoleNames(),
            // 'currencies'        => $this->when($this->currencies, function ($currencies) {
            //     return $currencies->map(function ($currency) {
            //         return [
            //             'id'     => $currency->id,
            //             'name'   => $currency->name,
            //             'symbol' => $currency->symbol,
            //             'code'   => $currency->code
            //         ];
            //     });
            // })
        ];
    }
}
