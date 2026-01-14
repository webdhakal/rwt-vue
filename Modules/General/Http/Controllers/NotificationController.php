<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\NotificationRepositoryInterface;
use Modules\General\Http\Requests\NotificationRequest;
use Modules\General\Transformers\NotificationCollection;
use Modules\General\Transformers\NotificationResource;

class NotificationController extends Controller
{
    public function __construct(protected NotificationRepositoryInterface $notificationRepository) {}

    public function index()
    {
        $notifications = $this->notificationRepository->all();
        $payload = new NotificationCollection($notifications);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $notification = $this->notificationRepository->findOne($id);
        $payload = new NotificationResource($notification);

        return $this->editResponse($payload);
    }

    public function store(NotificationRequest $request)
    {
        $notification = $this->notificationRepository->store($request);
        $payload = new NotificationResource($notification);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $notification = $this->notificationRepository->findByUuid($uuid);
        $payload = new NotificationResource($notification);

        return $this->showResponse($payload);
    }

    public function update(NotificationRequest $request, $uuid)
    {
        $notification = $this->notificationRepository->update($request, $uuid);
        $payload = new NotificationResource($notification);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->notificationRepository->destroy($uuid);

        $this->setMessage(__('Notification Delete Success...'));
        return $this->deletedResponse();
    }
}