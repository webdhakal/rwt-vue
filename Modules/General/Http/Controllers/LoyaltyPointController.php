<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\LoyaltyPointRepositoryInterface;
use Modules\General\Http\Requests\LoyaltyPointRequest;
use Modules\General\Transformers\LoyaltyPointCollection;
use Modules\General\Transformers\LoyaltyPointResource;

class LoyaltyPointController extends Controller
{
    public function __construct(protected LoyaltyPointRepositoryInterface $loyaltypointRepository) {}

    public function index()
    {
        $loyaltypoints = $this->loyaltypointRepository->all();
        $payload = new LoyaltyPointCollection($loyaltypoints);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $loyaltypoint = $this->loyaltypointRepository->findOne($id);
        $payload = new LoyaltyPointResource($loyaltypoint);

        return $this->editResponse($payload);
    }

    public function store(LoyaltyPointRequest $request)
    {
        $loyaltypoint = $this->loyaltypointRepository->store($request);
        $payload = new LoyaltyPointResource($loyaltypoint);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $loyaltypoint = $this->loyaltypointRepository->findByUuid($uuid);
        $payload = new LoyaltyPointResource($loyaltypoint);

        return $this->showResponse($payload);
    }

    public function update(LoyaltyPointRequest $request, $uuid)
    {
        $loyaltypoint = $this->loyaltypointRepository->update($request, $uuid);
        $payload = new LoyaltyPointResource($loyaltypoint);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->loyaltypointRepository->destroy($uuid);

        $this->setMessage(__('LoyaltyPoint Delete Success...'));
        return $this->deletedResponse();
    }
}
