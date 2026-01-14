<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\General\Enums\InviteStatusEnum;
use Modules\General\Interfaces\InviteRepositoryInterface;
use Modules\General\Http\Requests\InviteRequest;
use Modules\General\Transformers\InviteCollection;
use Modules\General\Transformers\InviteResource;

class InviteController extends Controller
{
    public function __construct(protected InviteRepositoryInterface $inviteRepository) {}

    public function index()
    {
        $invites = $this->inviteRepository->all();
        $payload = new InviteCollection($invites);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $invite = $this->inviteRepository->findOne($id);
        $payload = new InviteResource($invite);

        return $this->editResponse($payload);
    }

    public function store(InviteRequest $request)
    {
        $invite = $this->inviteRepository->store($request);
        $payload = new InviteResource($invite);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $invite = $this->inviteRepository->findByUuid($uuid);
        $payload = new InviteResource($invite);

        return $this->showResponse($payload);
    }

    public function update(InviteRequest $request, $uuid)
    {
        $invite = $this->inviteRepository->update($request, $uuid);
        $payload = new InviteResource($invite);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->inviteRepository->destroy($uuid);

        $this->setMessage(__('Invite Delete Success...'));
        return $this->deletedResponse();
    }

    public function accept(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|exists:invites,token',
            'email' => 'required|email'
        ]);

        $invite = $this->inviteRepository->findByToken($validated['token']);

        if (!$invite) {
            return $this->customErrorResponse('Link already been expired.', 400);
        }

        if ($invite->status === InviteStatusEnum::ACCEPTED->value) {
            return $this->customErrorResponse('Invite already accepted.', 400);
        }

        $invite->update([
            'status'      => InviteStatusEnum::ACCEPTED->value,
            'accepted_at' => now()
        ]);

        $this->setMessage('Invite accepted successfully');
        return $this->updatedResponse(InviteResource::make($invite));
    }
}
