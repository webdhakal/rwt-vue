<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\CampaignProductRepositoryInterface;
use Modules\Ecommerce\Http\Requests\CampaignProductRequest;
use Modules\Ecommerce\Transformers\CampaignProductCollection;
use Modules\Ecommerce\Transformers\CampaignProductResource;

class CampaignProductController extends Controller
{
    public function __construct(protected CampaignProductRepositoryInterface $campaignproductRepository) {}

    public function index()
    {
        $campaignProducts = $this->campaignproductRepository->all();
        $payload = new CampaignProductCollection($campaignProducts);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $campaignproduct = $this->campaignproductRepository->findOne($id);
        $payload = new CampaignProductResource($campaignproduct);

        return $this->editResponse($payload);
    }

    public function store(CampaignProductRequest $request)
    {
        $campaignproduct = $this->campaignproductRepository->store($request);
        $payload = new CampaignProductResource($campaignproduct);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $campaignproduct = $this->campaignproductRepository->findByUuid($uuid);
        $payload = new CampaignProductResource($campaignproduct);

        return $this->showResponse($payload);
    }

    public function update(CampaignProductRequest $request, $uuid)
    {
        $campaignproduct = $this->campaignproductRepository->update($request, $uuid);
        $payload = new CampaignProductResource($campaignproduct);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->campaignproductRepository->destroy($uuid);

        $this->setMessage(__('CampaignProduct Delete Success...'));
        return $this->deletedResponse();
    }
}