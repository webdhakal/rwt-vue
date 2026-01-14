<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\BranchRepositoryInterface;
use Modules\Admin\Http\Requests\BranchRequest;
use Modules\Admin\Transformers\BranchCollection;
use Modules\Admin\Transformers\BranchResource;

class BranchController extends Controller
{
    public function __construct(protected BranchRepositoryInterface $branchRepository) {}

    public function index()
    {
        $branchs = $this->branchRepository->all();
        $payload = new BranchCollection($branchs);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $branch = $this->branchRepository->findOne($id);
        $payload = new BranchResource($branch);

        return $this->editResponse($payload);
    }

    public function store(BranchRequest $request)
    {
        $branch = $this->branchRepository->store($request);
        $payload = new BranchResource($branch);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $branch = $this->branchRepository->findByUuid($uuid);
        $payload = new BranchResource($branch);

        return $this->showResponse($payload);
    }

    public function update(BranchRequest $request, $uuid)
    {
        $branch = $this->branchRepository->update($request, $uuid);
        $payload = new BranchResource($branch);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->branchRepository->destroy($uuid);

        $this->setMessage(__('Branch Delete Success...'));
        return $this->deletedResponse();
    }
}