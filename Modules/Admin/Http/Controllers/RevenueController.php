<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\RevenueRepositoryInterface;
use Modules\Admin\Http\Requests\RevenueRequest;
use Modules\Admin\Transformers\RevenueCollection;
use Modules\Admin\Transformers\RevenueResource;

class RevenueController extends Controller
{
    public function __construct(protected RevenueRepositoryInterface $revenueRepository) {}

    public function index()
    {
        $revenues = $this->revenueRepository->all();
        //$payload = new RevenueCollection($revenues);

        $this->setView('Backend/Revenue/Index');
        return $this->listResponse($revenues);
    }

    public function create()
    {
        $this->setView('Backend/Revenue/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $revenue = $this->revenueRepository->findOne($id);
        $payload = new RevenueResource($revenue);

        $this->setView('Backend/Revenue/Edit');
        return $this->editResponse($payload);
    }

    public function store(RevenueRequest $request)
    {
        $revenue = $this->revenueRepository->store($request);
        $payload = new RevenueResource($revenue);

        $this->setRoute('admin.revenues.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $revenue = $this->revenueRepository->findByUuid($uuid);
        $payload = new RevenueResource($revenue);

        return $this->showResponse($payload);
    }

    public function update(RevenueRequest $request, $uuid)
    {
        $revenue = $this->revenueRepository->update($request, $uuid);
        $payload = new RevenueResource($revenue);

        $this->setRoute('admin.revenues.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->revenueRepository->destroy($uuid);

        $this->setMessage(__('Revenue Delete Success...'));
        return $this->deletedResponse();
    }
}