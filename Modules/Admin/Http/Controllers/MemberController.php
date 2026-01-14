<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Admin\Entities\User;
use Modules\Admin\Interfaces\MemberRepositoryInterface;
use Modules\Admin\Http\Requests\MemberRequest;
use Modules\Admin\Interfaces\UserRepositoryInterface;
use Modules\Admin\Transformers\MemberCollection;
use Modules\Admin\Transformers\MemberResource;

class MemberController extends Controller
{
    public function __construct(protected MemberRepositoryInterface $memberRepository, protected UserRepositoryInterface $userRepository) {}

    public function index()
    {
        $members = $this->memberRepository->all();
        $payload = new MemberCollection($members);

        $users = User::all();

        $this->setView('admin/member/index');
        return $this->listResponse($payload, compact('users'));
    }

    public function create()
    {
        $this->setView('Backend/Member/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $member = $this->memberRepository->findOne($id);
        $payload = new MemberResource($member);

        // $this->setView('Backend/Member/Edit');
        return $this->editResponse($payload);
    }

    public function store(MemberRequest $request)
    {
        $member = $this->memberRepository->store($request);
        $payload = new MemberResource($member);

        $this->setRoute('admin.members.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $member = $this->memberRepository->findByUuid($uuid);
        $payload = new MemberResource($member);

        return $this->showResponse($payload);
    }

    public function update(MemberRequest $request, $uuid)
    {
        $member = $this->memberRepository->update($request, $uuid);
        $payload = new MemberResource($member);

        $this->setRoute('admin.members.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->memberRepository->destroy($uuid);

        $this->setMessage(__('Member Delete Success...'));
        return $this->deletedResponse();
    }
}
