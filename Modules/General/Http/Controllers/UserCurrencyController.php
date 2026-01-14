<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\UserCurrencyRepositoryInterface;
use Modules\General\Http\Requests\UserCurrencyRequest;
use Modules\General\Transformers\UserCurrencyCollection;
use Modules\General\Transformers\UserCurrencyResource;

class UserCurrencyController extends Controller
{
    public function __construct(protected UserCurrencyRepositoryInterface $usercurrencyRepository) {}

    public function index()
    {
        $usercurrencys = $this->usercurrencyRepository->all();
        $payload = new UserCurrencyCollection($usercurrencys);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $usercurrency = $this->usercurrencyRepository->findOne($id);
        $payload = new UserCurrencyResource($usercurrency);

        return $this->editResponse($payload);
    }

    public function store(UserCurrencyRequest $request)
    {
        $usercurrency = $this->usercurrencyRepository->store($request);
        $payload = new UserCurrencyResource($usercurrency);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $usercurrency = $this->usercurrencyRepository->findByUuid($uuid);
        $payload = new UserCurrencyResource($usercurrency);

        return $this->showResponse($payload);
    }

    public function update(UserCurrencyRequest $request, $uuid)
    {
        $usercurrency = $this->usercurrencyRepository->update($request, $uuid);
        $payload = new UserCurrencyResource($usercurrency);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->usercurrencyRepository->destroy($uuid);

        $this->setMessage(__('UserCurrency Delete Success...'));
        return $this->deletedResponse();
    }
}