<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\LoyaltyTransactionRepositoryInterface;
use Modules\General\Http\Requests\LoyaltyTransactionRequest;
use Modules\General\Transformers\LoyaltyTransactionCollection;
use Modules\General\Transformers\LoyaltyTransactionResource;

class LoyaltyTransactionController extends Controller
{
    public function __construct(protected LoyaltyTransactionRepositoryInterface $loyaltytransactionRepository) {}

    public function index()
    {
        $loyaltytransactions = $this->loyaltytransactionRepository->all();
        $payload = new LoyaltyTransactionCollection($loyaltytransactions);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $loyaltytransaction = $this->loyaltytransactionRepository->findOne($id);
        $payload = new LoyaltyTransactionResource($loyaltytransaction);

        return $this->editResponse($payload);
    }

    public function store(LoyaltyTransactionRequest $request)
    {
        $loyaltytransaction = $this->loyaltytransactionRepository->store($request);
        $payload = new LoyaltyTransactionResource($loyaltytransaction);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $loyaltytransaction = $this->loyaltytransactionRepository->findByUuid($uuid);
        $payload = new LoyaltyTransactionResource($loyaltytransaction);

        return $this->showResponse($payload);
    }

    public function update(LoyaltyTransactionRequest $request, $uuid)
    {
        $loyaltytransaction = $this->loyaltytransactionRepository->update($request, $uuid);
        $payload = new LoyaltyTransactionResource($loyaltytransaction);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->loyaltytransactionRepository->destroy($uuid);

        $this->setMessage(__('LoyaltyTransaction Delete Success...'));
        return $this->deletedResponse();
    }
}
