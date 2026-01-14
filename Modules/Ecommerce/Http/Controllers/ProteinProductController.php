<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ProteinProductRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProteinProductRequest;
use Modules\Ecommerce\Transformers\ProteinProductCollection;
use Modules\Ecommerce\Transformers\ProteinProductResource;

class ProteinProductController extends Controller
{
    public function __construct(protected ProteinProductRepositoryInterface $proteinproductRepository) {}

    public function index()
    {
        $proteinproducts = $this->proteinproductRepository->all();
        //$payload = new ProteinProductCollection($proteinproducts);

        $this->setView('Backend/ProteinProduct/Index');
        return $this->listResponse($proteinproducts);
    }

    public function create()
    {
        $this->setView('Backend/ProteinProduct/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $proteinproduct = $this->proteinproductRepository->findOne($id);
        $payload = new ProteinProductResource($proteinproduct);

        $this->setView('Backend/ProteinProduct/Edit');
        return $this->editResponse($payload);
    }

    public function store(ProteinProductRequest $request)
    {
        $proteinproduct = $this->proteinproductRepository->store($request);
        $payload = new ProteinProductResource($proteinproduct);

        $this->setRoute('admin.proteinproducts.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $proteinproduct = $this->proteinproductRepository->findByUuid($uuid);
        $payload = new ProteinProductResource($proteinproduct);

        return $this->showResponse($payload);
    }

    public function update(ProteinProductRequest $request, $uuid)
    {
        $proteinproduct = $this->proteinproductRepository->update($request, $uuid);
        $payload = new ProteinProductResource($proteinproduct);

        $this->setRoute('admin.proteinproducts.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->proteinproductRepository->destroy($uuid);

        $this->setMessage(__('ProteinProduct Delete Success...'));
        return $this->deletedResponse();
    }
}