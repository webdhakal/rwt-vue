<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\InventoryHistoryRepositoryInterface;
use Modules\Ecommerce\Http\Requests\InventoryHistoryRequest;
use Modules\Ecommerce\Transformers\InventoryHistoryCollection;
use Modules\Ecommerce\Transformers\InventoryHistoryResource;

class InventoryHistoryController extends Controller
{
    public function __construct(protected InventoryHistoryRepositoryInterface $inventoryhistoryRepository) {}

    public function index()
    {
        $inventoryhistorys = $this->inventoryhistoryRepository->all();
        $payload = new InventoryHistoryCollection($inventoryhistorys);

        $this->setView('Backend/Product/StockHistory');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $inventoryhistory = $this->inventoryhistoryRepository->findOne($id);
        $payload = new InventoryHistoryResource($inventoryhistory);

        return $this->editResponse($payload);
    }

    public function store(InventoryHistoryRequest $request)
    {
        $inventoryhistory = $this->inventoryhistoryRepository->store($request);
        $payload = new InventoryHistoryResource($inventoryhistory);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $inventoryhistory = $this->inventoryhistoryRepository->findByUuid($uuid);
        $payload = new InventoryHistoryResource($inventoryhistory);

        return $this->showResponse($payload);
    }

    public function update(InventoryHistoryRequest $request, $uuid)
    {
        $inventoryhistory = $this->inventoryhistoryRepository->update($request, $uuid);
        $payload = new InventoryHistoryResource($inventoryhistory);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->inventoryhistoryRepository->destroy($uuid);

        $this->setMessage(__('InventoryHistory Delete Success...'));
        return $this->deletedResponse();
    }
}
