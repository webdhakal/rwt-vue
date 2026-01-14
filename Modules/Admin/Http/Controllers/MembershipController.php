<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\MembershipRepositoryInterface;
use Modules\Admin\Http\Requests\MembershipRequest;
use Modules\Admin\Transformers\MembershipCollection;
use Modules\Admin\Transformers\MembershipResource;

class MembershipController extends Controller
{
    public function __construct(protected MembershipRepositoryInterface $membershipRepository) {}

    public function index()
    {
        $memberships = $this->membershipRepository->all();
        //$payload = new MembershipCollection($memberships);

        return $this->listResponse($memberships);
    }

    public function create()
    {
        $this->setView('Backend/Membership/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $membership = $this->membershipRepository->findOne($id);
        $payload = new MembershipResource($membership);

        $this->setView('Backend/Membership/Edit');
        return $this->editResponse($payload);
    }

    public function store(MembershipRequest $request)
    {
        $membership = $this->membershipRepository->store($request);
        $payload = new MembershipResource($membership);

        $this->setRoute('admin.memberships.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $membership = $this->membershipRepository->findByUuid($uuid);
        $payload = new MembershipResource($membership);

        return $this->showResponse($payload);
    }

    public function update(MembershipRequest $request, $uuid)
    {
        $membership = $this->membershipRepository->update($request, $uuid);
        $payload = new MembershipResource($membership);

        $this->setRoute('admin.memberships.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->membershipRepository->destroy($uuid);

        $this->setMessage(__('Membership Delete Success...'));
        return $this->deletedResponse();
    }
}
