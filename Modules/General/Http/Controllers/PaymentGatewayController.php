<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\PaymentGatewayRepositoryInterface;
use Modules\General\Http\Requests\PaymentGatewayRequest;
use Modules\General\Transformers\PaymentGatewayCollection;
use Modules\General\Transformers\PaymentGatewayResource;

class PaymentGatewayController extends Controller
{
    public function __construct(protected PaymentGatewayRepositoryInterface $paymentgatewayRepository) {}

    public function index()
    {
        $paymentGateways = $this->paymentgatewayRepository->all();
        $payload = new PaymentGatewayCollection($paymentGateways);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $paymentgateway = $this->paymentgatewayRepository->findOne($id);
        $payload = new PaymentGatewayResource($paymentgateway);

        return $this->editResponse($payload);
    }

    public function store(PaymentGatewayRequest $request)
    {
        $paymentgateway = $this->paymentgatewayRepository->store($request);
        $payload = new PaymentGatewayResource($paymentgateway);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $paymentgateway = $this->paymentgatewayRepository->findByUuid($uuid);
        $payload = new PaymentGatewayResource($paymentgateway);

        return $this->showResponse($payload);
    }

    public function update(PaymentGatewayRequest $request, $uuid)
    {
        $paymentgateway = $this->paymentgatewayRepository->update($request, $uuid);
        $payload = new PaymentGatewayResource($paymentgateway);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->paymentgatewayRepository->destroy($uuid);

        $this->setMessage(__('PaymentGateway Delete Success...'));
        return $this->deletedResponse();
    }
}
