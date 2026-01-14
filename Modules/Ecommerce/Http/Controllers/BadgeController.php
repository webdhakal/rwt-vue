<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\BadgeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\BadgeRequest;
use Modules\Ecommerce\Transformers\BadgeCollection;
use Modules\Ecommerce\Transformers\BadgeResource;

class BadgeController extends Controller
{
    public function __construct(protected BadgeRepositoryInterface $badgeRepository) {}

    public function index()
    {
        $badges = $this->badgeRepository->all();
        $payload = new BadgeCollection($badges);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $badge = $this->badgeRepository->findOne($id);
        $payload = new BadgeResource($badge);

        return $this->editResponse($payload);
    }

    public function store(BadgeRequest $request)
    {
        $badge = $this->badgeRepository->store($request);
        $payload = new BadgeResource($badge);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $badge = $this->badgeRepository->findByUuid($uuid);
        $payload = new BadgeResource($badge);

        return $this->showResponse($payload);
    }

    public function update(BadgeRequest $request, $uuid)
    {
        $badge = $this->badgeRepository->update($request, $uuid);
        $payload = new BadgeResource($badge);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->badgeRepository->destroy($uuid);

        $this->setMessage(__('Badge Delete Success...'));
        return $this->deletedResponse();
    }
}