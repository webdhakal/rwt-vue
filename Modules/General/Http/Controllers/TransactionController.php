<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\TransactionRepositoryInterface;
use Modules\General\Http\Requests\TransactionRequest;
use Modules\General\Transformers\TransactionCollection;
use Modules\General\Transformers\TransactionResource;

class TransactionController extends Controller
{
    public function __construct(protected TransactionRepositoryInterface $transactionRepository) {}

    public function index()
    {
        $transactions = $this->transactionRepository->all();
        $payload = new TransactionCollection($transactions);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $transaction = $this->transactionRepository->findOne($id);
        $payload = new TransactionResource($transaction);

        return $this->editResponse($payload);
    }

    public function store(TransactionRequest $request)
    {
        $transaction = $this->transactionRepository->store($request);
        $payload = new TransactionResource($transaction);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $transaction = $this->transactionRepository->findByUuid($uuid);
        $payload = new TransactionResource($transaction);

        return $this->showResponse($payload);
    }

    public function update(TransactionRequest $request, $uuid)
    {
        $transaction = $this->transactionRepository->update($request, $uuid);
        $payload = new TransactionResource($transaction);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->transactionRepository->destroy($uuid);

        $this->setMessage(__('Transaction Delete Success...'));
        return $this->deletedResponse();
    }
}