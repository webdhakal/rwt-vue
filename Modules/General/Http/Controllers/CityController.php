<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\CityRepositoryInterface;
use Modules\General\Http\Requests\CityRequest;
use Modules\General\Transformers\CityCollection;
use Modules\General\Transformers\CityResource;

class CityController extends Controller
{
    public function __construct(protected CityRepositoryInterface $cityRepository) {}

    public function index()
    {
        $citys = $this->cityRepository->all();
        $payload = new CityCollection($citys);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $city = $this->cityRepository->findOne($id);
        $payload = new CityResource($city);

        return $this->editResponse($payload);
    }

    public function store(CityRequest $request)
    {
        $city = $this->cityRepository->store($request);
        $payload = new CityResource($city);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $city = $this->cityRepository->findByUuid($uuid);
        $payload = new CityResource($city);

        return $this->showResponse($payload);
    }

    public function update(CityRequest $request, $uuid)
    {
        $city = $this->cityRepository->update($request, $uuid);
        $payload = new CityResource($city);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->cityRepository->destroy($uuid);

        $this->setMessage(__('City Delete Success...'));
        return $this->deletedResponse();
    }
}
