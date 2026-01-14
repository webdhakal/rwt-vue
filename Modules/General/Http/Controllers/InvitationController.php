<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\Admin\Entities\User;
use Modules\General\Entities\Invitation;
use Modules\General\Enums\InviteStatusEnum;
use Modules\General\Enums\StatusStringEnum;
use Modules\General\Interfaces\InvitationRepositoryInterface;
use Modules\General\Http\Requests\InvitationRequest;
use Modules\General\Transformers\InvitationCollection;
use Modules\General\Transformers\InvitationResource;

class InvitationController extends Controller
{
    public function __construct(protected InvitationRepositoryInterface $invitationRepository) {}

    public function index()
    {
        $invitations = $this->invitationRepository->all();
        $payload = new InvitationCollection($invitations);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $invitation = $this->invitationRepository->findOne($id);
        $payload = new InvitationResource($invitation);

        return $this->editResponse($payload);
    }

    public function store(InvitationRequest $request)
    {
        $sender   = $request->auth;

        // if (!$sender->is_active || !$receiver->is_active) {
        //     return $this->customErrorResponse('Both players must be online', 403);
        // }

        if (in_array($sender->id, $request->receivers)) {
            return $this->customErrorResponse('Cannot invite yourself', 403);
        }

        $invitation = $this->invitationRepository->store($request);

        // Notify receiver via WebSocket
        // event(new \App\Events\InvitationReceived($invitation));

        $this->setMessage(__('Invitation Send Success...'));
        return $this->createdResponse(InvitationResource::make($invitation));
    }

    public function show($uuid)
    {
        $invitation = $this->invitationRepository->findByUuid($uuid);
        $payload = new InvitationResource($invitation);

        return $this->showResponse($payload);
    }

    public function update(InvitationRequest $request, $uuid)
    {
        $invitation = $this->invitationRepository->update($request, $uuid);
        $payload = new InvitationResource($invitation);

        $this->setMessage(__('Invitation Update Success...'));
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->invitationRepository->destroy($uuid);

        $this->setMessage(__('Invitation Delete Success...'));
        return $this->deletedResponse();
    }

    public function accept(Request $request)
    {
        $validated = $request->validate([
            'token' => 'required|exists:invitations,token'
        ]);

        $invite = $this->invitationRepository->findByToken($validated['token']);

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
        return $this->updatedResponse(InvitationResource::make($invite));
    }
}
