<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\TaxPolicyRepositoryInterface;
use Modules\Ecommerce\Http\Requests\TaxPolicyRequest;
use Modules\Ecommerce\Transformers\TaxPolicyCollection;
use Modules\Ecommerce\Transformers\TaxPolicyResource;

class TaxPolicyController extends Controller
{
    public function __construct(protected TaxPolicyRepositoryInterface $taxpolicyRepository) {}

    public function index()
    {
        $taxPolicies = $this->taxpolicyRepository->all();
        $payload = new TaxPolicyCollection($taxPolicies);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $taxpolicy = $this->taxpolicyRepository->findOne($id);
        $payload = new TaxPolicyResource($taxpolicy);

        return $this->editResponse($payload);
    }

    public function store(TaxPolicyRequest $request)
    {
        $taxpolicy = $this->taxpolicyRepository->store($request);
        $payload = new TaxPolicyResource($taxpolicy);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $taxpolicy = $this->taxpolicyRepository->findByUuid($uuid);
        $payload = new TaxPolicyResource($taxpolicy);

        return $this->showResponse($payload);
    }

    public function update(TaxPolicyRequest $request, $uuid)
    {
        $taxpolicy = $this->taxpolicyRepository->update($request, $uuid);
        $payload = new TaxPolicyResource($taxpolicy);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->taxpolicyRepository->destroy($uuid);

        $this->setMessage(__('TaxPolicy Delete Success...'));
        return $this->deletedResponse();
    }
}