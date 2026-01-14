<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Modules\Ecommerce\Entities\ProductVariant;
use Modules\Ecommerce\Http\Requests\ProductVariantBulkRequest;
use Modules\Ecommerce\Interfaces\ProductVariantRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductVariantRequest;
use Modules\Ecommerce\Transformers\ProductVariantCollection;
use Modules\Ecommerce\Transformers\ProductVariantResource;

class ProductVariantController extends Controller
{
    public function __construct(protected ProductVariantRepositoryInterface $productvariantRepository) {}

    public function index()
    {
        $productvariants = $this->productvariantRepository->all();
        $payload = new ProductVariantCollection($productvariants);

        return $this->listResponse($payload);
    }

    public function store(ProductVariantRequest $request)
    {
        $productvariant = $this->productvariantRepository->store($request);
        $payload = new ProductVariantResource($productvariant);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $productvariant = $this->productvariantRepository->findByUuid($uuid);
        $payload = new ProductVariantResource($productvariant);

        return $this->showResponse($payload);
    }

    public function update(ProductVariantRequest $request, $uuid)
    {
        $productvariant = $this->productvariantRepository->update($request, $uuid);
        $payload = new ProductVariantResource($productvariant);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->productvariantRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }

    public function bulkUpdate(ProductVariantBulkRequest $request)
    {
        $preparedVariants = collect($request->input('acquired_stocks'))->mapWithKeys(function ($item) {
            $stock = $item['stockType'] === 'purchase'
                ? $item['stock'] + $item['new_stock']
                : max(0, $item['stock'] - $item['new_stock']);
            return [$item['variant_id'] => [
                'stock' => $stock,
                'status' => $item['status'],
                'is_backorder' => $item['is_backorder'],
            ]];
        });

        $variantIds = array_keys($preparedVariants->toArray());
        $variants = ProductVariant::whereIn('uuid', $variantIds)->get();

        foreach ($variants as $variant) {
            $fields = $preparedVariants[$variant->uuid];
            $variant->update($fields);
        }

        $this->setMessage('Stock level updated successfully.');
        return $this->updatedResponse([]);
    }
}
