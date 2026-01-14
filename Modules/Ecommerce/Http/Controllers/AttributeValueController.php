<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\AttributeValueRepositoryInterface;
use Modules\Ecommerce\Http\Requests\AttributeValueRequest;
use Modules\Ecommerce\Transformers\AttributeValueCollection;
use Modules\Ecommerce\Transformers\AttributeValueResource;

class AttributeValueController extends Controller
{
    public function __construct(protected AttributeValueRepositoryInterface $attributevalueRepository) {}

    public function index()
    {
        $attributeValues = $this->attributevalueRepository->all();
        $payload = new AttributeValueCollection($attributeValues);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $attributevalue = $this->attributevalueRepository->findOne($id);
        $payload = new AttributeValueResource($attributevalue);

        return $this->editResponse($payload);
    }

    public function store(AttributeValueRequest $request)
    {
        $attributevalue = $this->attributevalueRepository->store($request);
        $payload = new AttributeValueResource($attributevalue);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $attributevalue = $this->attributevalueRepository->findByUuid($uuid);
        $payload = new AttributeValueResource($attributevalue);

        return $this->showResponse($payload);
    }

    public function update(AttributeValueRequest $request, $uuid)
    {
        $attributevalue = $this->attributevalueRepository->update($request, $uuid);
        $payload = new AttributeValueResource($attributevalue);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->attributevalueRepository->destroy($uuid);

        $this->setMessage(__('AttributeValue Delete Success...'));
        return $this->deletedResponse();
    }
}