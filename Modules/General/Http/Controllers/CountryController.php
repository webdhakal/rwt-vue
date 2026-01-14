<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\CountryRepositoryInterface;
use Modules\General\Http\Requests\CountryRequest;
use Modules\General\Transformers\CountryCollection;
use Modules\General\Transformers\CountryResource;

class CountryController extends Controller
{
    public function __construct(protected CountryRepositoryInterface $countryRepository) {}

    public function index()
    {
        $countrys = $this->countryRepository->all();
        $payload = new CountryCollection($countrys);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $country = $this->countryRepository->findOne($id);
        $payload = new CountryResource($country);

        return $this->editResponse($payload);
    }

    public function store(CountryRequest $request)
    {
        $country = $this->countryRepository->store($request);
        $payload = new CountryResource($country);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $country = $this->countryRepository->findByUuid($uuid);
        $payload = new CountryResource($country);

        return $this->showResponse($payload);
    }

    public function update(CountryRequest $request, $uuid)
    {
        $country = $this->countryRepository->update($request, $uuid);
        $payload = new CountryResource($country);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->countryRepository->destroy($uuid);

        $this->setMessage(__('Country Delete Success...'));
        return $this->deletedResponse();
    }
}