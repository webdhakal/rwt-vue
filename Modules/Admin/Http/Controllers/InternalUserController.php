<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;
use App\Enums\UserRoleEnum;
use App\Enums\UserStatusEnum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Admin\Entities\Company;
use Modules\Admin\Entities\User;
use Modules\Admin\Interfaces\UserRepositoryInterface;
use Modules\Admin\Http\Requests\UserRequest;
use Modules\Admin\Transformers\CompanyCollection;
use Modules\Admin\Transformers\CompanyResource;
use Modules\Admin\Transformers\SiteCollection;
use Modules\Admin\Transformers\UserCollection;
use Modules\Admin\Transformers\UserResource;
use Modules\General\Entities\Country;
use Modules\General\Repositories\WalletRepository;

class InternalUserController extends Controller
{
    public function __construct(protected UserRepositoryInterface $userRepository) {}

    public function index(Request $request)
    {
        $users = $this->userRepository->all();
        $payload = new UserCollection($users);

        $userStatusOptions = makeEnumOptions(UserStatusEnum::class);
        $userRoleOptions = makeEnumOptions(UserRoleEnum::class);

        $this->setCompact(compact('userStatusOptions', 'userRoleOptions'));

        $this->setView('Backend/InternalUser/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $userStatusOptions = makeEnumOptions(UserStatusEnum::class);
        $userRoleOptions = makeEnumOptions(UserRoleEnum::class);

        $countries = Country::whereStatus(true)->paginate(8);
        $this->setCompact(compact('userStatusOptions', 'userRoleOptions', 'countries'));

        $this->setView('Backend/InternalUser/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $user = $this->userRepository->findByUuid($id);

        $userStatusOptions = makeEnumOptions(UserStatusEnum::class);
        $userRoleOptions = makeEnumOptions(UserRoleEnum::class);

        $this->setCompact(compact('userStatusOptions', 'userRoleOptions'));

        $this->setView('Backend/InternalUser/Edit');
        $this->setMessage('User fetched successfully');

        $payload = new UserResource($user);

        return $this->editResponse($payload);
    }

    public function store(UserRequest $request)
    {
        $user    = $this->userRepository->store($request);

        if ($request->filled('role')) {
            // Remove previous roles and assign the new one
            $user->syncRoles([$request->role]);
        }

        if ($request->has('wallet')) {
            $wallet = $user->getOrCreateWallet($user->walletName());
            $wallet->fill($request->wallet)->save();
        }

        $payload = new UserResource($user);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $user = $this->userRepository->findByUuid($uuid);
        $payload = new UserResource($user);

        return $this->showResponse($payload);
    }

    public function update(UserRequest $request, $uuid)
    {
        $user    = $this->userRepository->update($request, $uuid);

        if ($request->filled('role')) {
            // Remove previous roles and assign the new one
            $user->syncRoles([$request->role]);
        }

        if ($request->has('wallet')) {
            $wallet = $user->getOrCreateWallet($user->walletName());
            $wallet->fill($request->wallet)->save();
        }

        $payload = new UserResource($user);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->userRepository->destroy($uuid);

        $this->setMessage(__('User Delete Success...'));
        return $this->deletedResponse();
    }

    public function assignRole(Request $request, $uuid)
    {
        $validated = $request->validate([
            'roles'   => 'required|array',
            'roles.*' => 'string|exists:roles,name',
        ]);

        $user = $this->userRepository->findByUuid($uuid);
        $user->syncRoles($validated['roles']); // Or use ->assignRole() to keep existing
        $user->save();

        $this->setMessage('Roles assigned successfully.');

        $payload = new UserResource($user);
        return $this->updatedResponse($payload);
    }

    public function getSites(Request $request)
    {
        if (!$request->auth->currentSite) {
            return $this->customErrorResponse('No any sites are assigned.', 200);
        }

        $currentSite = $request->auth->currentSite;

        $sites = $currentSite->sites()->get();

        $payload = CompanyResource::collection($sites);

        return $this->listResponse($payload);
    }
}
