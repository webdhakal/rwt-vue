<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\CurrencyRateRepositoryInterface;
use Modules\General\Http\Requests\CurrencyRateRequest;
use Modules\General\Transformers\CurrencyRateCollection;
use Modules\General\Transformers\CurrencyRateResource;

class CurrencyRateController extends Controller
{
    public function __construct(protected CurrencyRateRepositoryInterface $currencyrateRepository) {}

    public function index()
    {
        $currencyrates = $this->currencyrateRepository->all();
        $payload = new CurrencyRateCollection($currencyrates);

        $this->setView('Backend/CurrencyRate/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $this->setView('Backend/CurrencyRate/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $currencyrate = $this->currencyrateRepository->findOne($id);
        $payload = new CurrencyRateResource($currencyrate);

        $this->setView('Backend/CurrencyRate/Edit');
        return $this->editResponse($payload);
    }

    public function store(CurrencyRateRequest $request)
    {
        $currencyrate = $this->currencyrateRepository->store($request);
        $payload = new CurrencyRateResource($currencyrate);

        $this->setRoute('admin.currencyrates.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $currencyrate = $this->currencyrateRepository->findByUuid($uuid);
        $payload = new CurrencyRateResource($currencyrate);

        return $this->showResponse($payload);
    }

    public function update(CurrencyRateRequest $request, $uuid)
    {
        $currencyrate = $this->currencyrateRepository->update($request, $uuid);
        $payload = new CurrencyRateResource($currencyrate);

        $this->setRoute('admin.currencyrates.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->currencyrateRepository->destroy($uuid);

        $this->setMessage(__('CurrencyRate Delete Success...'));
        return $this->deletedResponse();
    }
}