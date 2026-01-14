<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\CurrencyRepositoryInterface;
use Modules\General\Http\Requests\CurrencyRequest;
use Modules\General\Transformers\CurrencyCollection;
use Modules\General\Transformers\CurrencyResource;

class CurrencyController extends Controller
{
    public function __construct(protected CurrencyRepositoryInterface $currencyRepository) {}

    public function index()
    {
        $currencies = $this->currencyRepository->all();
        $payload = new CurrencyCollection($currencies);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $currency = $this->currencyRepository->findOne($id);
        $payload = new CurrencyResource($currency);

        return $this->editResponse($payload);
    }

    public function store(CurrencyRequest $request)
    {
        $currency = $this->currencyRepository->store($request);
        $payload = new CurrencyResource($currency);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $currency = $this->currencyRepository->findByUuid($uuid);
        $payload = new CurrencyResource($currency);

        return $this->showResponse($payload);
    }

    public function update(CurrencyRequest $request, $uuid)
    {
        $currency = $this->currencyRepository->update($request, $uuid);
        $payload = new CurrencyResource($currency);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->currencyRepository->destroy($uuid);

        $this->setMessage(__('Currency Delete Success...'));
        return $this->deletedResponse();
    }
}
