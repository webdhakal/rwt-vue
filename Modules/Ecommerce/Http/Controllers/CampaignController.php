<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\CampaignRepositoryInterface;
use Modules\Ecommerce\Http\Requests\CampaignRequest;
use Modules\Ecommerce\Transformers\CampaignCollection;
use Modules\Ecommerce\Transformers\CampaignResource;

class CampaignController extends Controller
{
    public function __construct(protected CampaignRepositoryInterface $campaignRepository) {}

    public function index()
    {
        $campaigns = $this->campaignRepository->all();
        $payload = new CampaignCollection($campaigns);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $campaign = $this->campaignRepository->findOne($id);
        $payload = new CampaignResource($campaign);

        return $this->editResponse($payload);
    }

    public function store(CampaignRequest $request)
    {
        $campaign = $this->campaignRepository->store($request);
        $payload = new CampaignResource($campaign);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $campaign = $this->campaignRepository->findByUuid($uuid);
        $payload = new CampaignResource($campaign);

        return $this->showResponse($payload);
    }

    public function update(CampaignRequest $request, $uuid)
    {
        $campaign = $this->campaignRepository->update($request, $uuid);
        $payload = new CampaignResource($campaign);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->campaignRepository->destroy($uuid);

        $this->setMessage(__('Campaign Delete Success...'));
        return $this->deletedResponse();
    }
}