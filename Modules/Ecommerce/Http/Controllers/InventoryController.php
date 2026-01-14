<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Interfaces\InventoryRepositoryInterface;
use Modules\Ecommerce\Http\Requests\InventoryRequest;
use Modules\Ecommerce\Transformers\InventoryCollection;
use Modules\Ecommerce\Transformers\InventoryProductCollection;
use Modules\Ecommerce\Transformers\InventoryResource;

class InventoryController extends Controller
{
    public function __construct(protected InventoryRepositoryInterface $inventoryRepository) {}

    public function index()
    {
        $products = Product::whereHas('inventories')
            ->with(['variants', 'inventories.inventoryHistory', 'inventories.productVariant'])
            ->withSum('inventories as total_stock', 'stock_count')
            ->withSum('inventories as total_sold', 'sold_count')
            ->orderByDesc('total_stock')
            ->paginate(10);

        $payload = new InventoryProductCollection($products);

        $this->setView('Backend/Product/StockIndex');
        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $inventory = $this->inventoryRepository->findOne($id);
        $payload = new InventoryResource($inventory);

        return $this->editResponse($payload);
    }

    public function store(InventoryRequest $request)
    {
        $inventory = $this->inventoryRepository->store($request);
        $payload = new InventoryResource($inventory);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $inventory = $this->inventoryRepository->findByUuid($uuid);
        $payload = new InventoryResource($inventory);

        return $this->showResponse($payload);
    }

    public function update(InventoryRequest $request, $uuid)
    {
        $inventory = $this->inventoryRepository->update($request, $uuid);
        $payload = new InventoryResource($inventory);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->inventoryRepository->destroy($uuid);

        $this->setMessage(__('Inventory Delete Success...'));
        return $this->deletedResponse();
    }
}
