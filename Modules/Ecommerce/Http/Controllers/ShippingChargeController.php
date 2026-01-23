<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\ShippingChargeRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ShippingChargeRequest;
use Modules\Ecommerce\Transformers\ShippingChargeCollection;
use Modules\Ecommerce\Transformers\ShippingChargeResource;
use Modules\General\Entities\Country;
use Modules\General\Entities\State;

class ShippingChargeController extends Controller
{
    public function __construct(protected ShippingChargeRepositoryInterface $shippingchargeRepository) {}

    public function index()
    {
        // $countryId = Country::DEFAULT_COUNTRY_ID;
        $shippingCharges = $this->shippingchargeRepository->all();
        $payload = new ShippingChargeCollection($shippingCharges);
        $filters = request()->only(['postal_code']);

        // $defaultStates = State::query()
        //     ->where('country_id', $countryId)
        //     ->orderBy('name', 'asc')
        //     ->get();

        // $defaultStatesOptions = $defaultStates
        //     ->map(function ($state) {
        //         return [
        //             'label'   => "{$state->name}",
        //             'value'   => $state->id,
        //         ];
        //     });

        $this->setView('Backend/ShippingCharge/Index');
        // $this->setCompact([
        // 'defaultStatesOptions' => $defaultStatesOptions,
        // ]);

        return $this->listResponse($payload, compact('filters'));
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $shippingcharge = $this->shippingchargeRepository->findOne($id);
        $payload = new ShippingChargeResource($shippingcharge);

        return $this->editResponse($payload);
    }

    public function store(ShippingChargeRequest $request)
    {
        $shippingcharge = $this->shippingchargeRepository->store($request);
        $payload = new ShippingChargeResource($shippingcharge);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $shippingcharge = $this->shippingchargeRepository->findByUuid($uuid);
        $payload = new ShippingChargeResource($shippingcharge);

        return $this->showResponse($payload);
    }

    public function update(ShippingChargeRequest $request, $uuid)
    {
        $shippingcharge = $this->shippingchargeRepository->update($request, $uuid);
        $payload = new ShippingChargeResource($shippingcharge);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->shippingchargeRepository->destroy($uuid);

        $this->setMessage(__('ShippingCharge Delete Success...'));
        return $this->deletedResponse();
    }
}
