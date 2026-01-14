<?php

namespace App\Http\Controllers\Admin;

use App\Base\BaseController as Controller;
use App\Enums\UserRoleEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Admin\Entities\User;
use Modules\Admin\Transformers\UserCollection;
use Modules\Admin\Transformers\UserResource;
use Modules\Ecommerce\Entities\Category;
use Modules\General\Entities\Wallet;
use Modules\General\Enums\WalletRecurringTypeEnum;

class CreditAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $users = collect();
        $siteUserOptions = collect();

        if ($request->auth->hasRole(UserRoleEnum::SUPERADMIN)) {
            $usersWithWallet = User::query()
                ->whereHas('wallets')
                ->with('wallets')
                ->where('id', '!=', $request->auth->id)
                ->paginate(10);

            $users = UserCollection::make($usersWithWallet);

            $siteUserOptions = User::query()
                ->where('id', '!=', $request->auth?->id) // safe check
                ->whereHas('roles', function ($q) {
                    $q->whereIn('name', UserRoleEnum::sites());
                })
                ->get()
                ->map(function ($user) {
                    return [
                        'label' => "{$user->name} : {$user?->address?->full_address}",
                        'value' => $user->uuid,
                    ];
                });
        } else {
            $usersWithWallet = User::query()
                ->whereHas('wallets')
                ->whereHas('staffs')
                ->with('wallets', 'staffs')
                ->where('id', '!=', $request->auth->id)
                ->paginate(10);

            $users = UserCollection::make($usersWithWallet);

            if (isset($request->auth->sites) && !empty($request->auth->sites)) {
                $siteUserOptions = $request->auth->sites
                    ->map(function ($site) {
                        return [
                            'label'   => "{$site->name} : {$site->email}",
                            'value'   => $site->uuid,
                        ];
                    });
            }
        }

        $creditTypes = makeEnumOptions(WalletRecurringTypeEnum::class);

        return Inertia::render(
            'Admin/CreditAccount/Index',
            compact(
                'users',
                'creditTypes',
                'siteUserOptions'
            )
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        if ($request->has('wallet.status')) {
            $request->auth->updateWalletStatus($request->wallet['status']);
        }

        if ($request->has('wallet.type')) {
            $request->auth->updateWalletRecurringType($request->wallet['type']);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
