<?php

namespace Modules\General\Repositories;

use Modules\General\Interfaces\MetaFieldRepositoryInterface;
use Modules\General\Entities\MetaField;
use App\Base\BaseRepository;
use Modules\Ecommerce\Enums\PaymentStatusEnum;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use Illuminate\Support\Facades\Cache;
use Modules\Admin\Entities\Branch;
use Modules\Booking\Enums\AppointmentStatusEnum;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Tag;
use Modules\General\Entities\RefundReason;
use Modules\General\Entities\ReviewReason;
use Illuminate\Support\Str;
use Modules\Admin\Entities\Game;
use Modules\Admin\Entities\User;
use Modules\Admin\Enums\CommissionTypeEnum;
use Modules\Admin\Enums\GameTypeEnum;
use Modules\Ecommerce\Entities\Color;
use Modules\Ecommerce\Entities\Size;
use Modules\Ecommerce\Enums\DeliveryMethodEnum;
use Modules\Ecommerce\Enums\PaymentMethodEnum;
use Modules\Ecommerce\Enums\ProductStatusEnum;
use Modules\Ecommerce\Enums\StockStatusEnum;
use Modules\General\Entities\City;
use Modules\General\Entities\Country;
use Modules\General\Entities\GameSquad;
use Modules\General\Entities\State;
use Modules\General\Enums\BusinessTypeEnum;
use Modules\General\Enums\CategoryTypeEnum;
use Modules\General\Enums\CouponTypeEnum;
use Modules\General\Enums\InviteStatusEnum;
use Spatie\Permission\Models\Role;

class MetaFieldRepository extends BaseRepository implements MetaFieldRepositoryInterface
{
    public function __construct()
    {
        // parent::__construct($model);
    }

    public function getRefundReasons()
    {
        return RefundReason::whereStatus(1)
            ->select(['uuid', 'name'])
            ->get()
            ->map(fn($item) => [
                'id'   => $item->uuid,
                'name' => $item->name
            ]);
    }

    public function getBranches()
    {
        return Branch::whereStatus(1)
            ->select(['uuid', 'name'])
            ->get()
            ->map(fn($item) => [
                'id'   => $item->uuid,
                'name' => $item->name
            ]);
    }

    public function getReviewReasons()
    {
        return ReviewReason::whereStatus(1)
            ->select(['uuid', 'name'])
            ->get()
            ->map(fn($item) => [
                'id'   => $item->uuid,
                'name' => $item->name
            ]);
    }

    public function getCategories($type = 'product')
    {
        $categories = Category::query()
            ->where('status', 1)
            ->select(['uuid', 'name', 'description', 'type'])
            ->get()
            ->groupBy('type')
            ->map(function ($group) {
                return $group->map(fn($item) => [
                    'id' => $item->uuid,
                    'name' => $item->name,
                ]);
            });

        return isset($categories[$type]) ? $categories[$type] : [];
    }

    public function getColors($type = 'product')
    {
        return Color::query()
            ->select(['uuid', 'name', 'color_code'])
            ->get()
            ->map(function ($color) {
                return [
                    'id'         => $color->uuid,
                    'name'       => $color->name,
                    'color_code' => $color->color_code,
                ];
            });
    }

    public function getSizes($type = 'product')
    {
        return Size::query()
            ->select(['uuid', 'name', 'size_code'])
            ->get()
            ->map(function ($size) {
                return [
                    'id'        => $size->uuid,
                    'name'      => $size->name,
                    'size_code' => $size->size_code,
                ];
            });
    }

    public function getTags()
    {
        return Tag::query()
            ->select(['uuid', 'name'])
            ->get()
            ->map(fn($item) => [
                'id'   => $item->uuid,
                'name' => $item->name,
            ]);
    }

    public function getRolePermissions()
    {
        return Role::with('permissions:id,name') // eager load permissions
            ->select(['id', 'name'])
            ->get()
            ->map(fn($role) => [
                'id'          => $role->id,
                'name'        => $role->name,
                'permissions' => $role->permissions->map(fn($perm) => [
                    'id'   => $perm->id,
                    'name' => $perm->name,
                ]),
            ]);
    }

    public function countries()
    {
        //cache 24 hour
        $countries = Cache::remember('countries', 1440, function () {
            return Country::query()
                // ->when(request()->has('country'), function ($query) {
                //     $query->where('id', request('country'));
                // })
                ->whereStatus(1)->orderBy('name', 'asc')
                ->get()
                ->map(fn($item) => [
                    'id'   => $item->id,
                    'name' => $item->name
                ]);
        });
        return $countries;
    }

    public function states()
    {
        $request = request();
        if (!$request->has('country')) {
            return collect();
        }
        $states = Cache::remember("states_country_{$request->country}", 1440, function () use ($request) {
            return State::query()
                ->where('country_id', $request->country)->orderBy('name', 'asc')
                ->get()
                ->map(fn($item) => [
                    'id'   => $item->id,
                    'name' => $item->name
                ]);
        });
        return $states;
    }

    public function cities()
    {
        $request = request();
        if (!$request->has('state')) {
            return collect();
        }
        $cities = Cache::remember("cities_state_{$request->state}_country_{$request->country}", 1440, function () use ($request) {
            return City::query()
                ->where('state_id', $request->state)->orderBy('name', 'asc')
                ->get()
                ->map(fn($item) => [
                    'id'   => $item->id,
                    'name' => $item->name
                ]);
        });

        return $cities;
    }

    public function getEnums()
    {
        return [
            'user_status' => collect(UserStatusEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'category_types' => collect(CategoryTypeEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'coupon_types' => collect(CouponTypeEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'business_types' => collect(BusinessTypeEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'stock_status' => collect(StockStatusEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'commission_type' => collect(CommissionTypeEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'product_status' => collect(ProductStatusEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            // 'appointment_status' => collect(AppointmentStatusEnum::cases())
            //     ->map(fn($status) => [
            //         $status->value => Str::of($status->name)->replace('_', ' ')->title(),
            //     ])
            //     ->values()
            //     ->toArray(),

            'delivery_methods' => collect(DeliveryMethodEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'payment_methods' => collect(PaymentMethodEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'payment_status' => collect(PaymentStatusEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),

            'invite_status' => collect(InviteStatusEnum::cases())
                ->map(fn($status) => [
                    $status->value => Str::of($status->name)->replace('_', ' ')->title(),
                ])
                ->values()
                ->toArray(),
        ];
    }
}
