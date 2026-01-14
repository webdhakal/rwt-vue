<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ColorRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ColorRequest;
use Modules\Ecommerce\Transformers\ColorCollection;
use Modules\Ecommerce\Transformers\ColorResource;

class ColorController extends Controller
{
    public function __construct(protected ColorRepositoryInterface $colorRepository) {}

    public function index()
    {
        $colors = $this->colorRepository->all();
        $payload = new ColorCollection($colors);

        return $this->listResponse($payload);
    }

    public function store(ColorRequest $request)
    {
        $color = $this->colorRepository->store($request);
        $payload = new ColorResource($color);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $color = $this->colorRepository->findByUuid($uuid);
        $payload = new ColorResource($color);

        return $this->showResponse($payload);
    }

    public function update(ColorRequest $request, $uuid)
    {
        $color = $this->colorRepository->update($request, $uuid);
        $payload = new ColorResource($color);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->colorRepository->destroy($uuid);

        return $this->deletedResponse($uuid);
    }
}
