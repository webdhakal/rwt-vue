<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Modules\General\Entities\City;
use Modules\General\Entities\Country;
use Modules\General\Entities\State;
use Modules\General\Http\Requests\GeoRequest;
use Modules\General\Transformers\CityResource;
use Modules\General\Transformers\CountryCollection;
use Modules\General\Transformers\CountryResource;
use Modules\General\Transformers\GeoCollection;
use Modules\General\Transformers\GeoResource;
use Modules\General\Transformers\StateResource;

class GeoController extends BaseController
{
    private const CACHE_TTL = 1440; // 24 hours

    /**
     * Unified Geo API: Returns countries, states, or cities based on request input.
     */
    public function index(GeoRequest $request)
    {
        $countryId = $request->validated('country', Country::DEFAULT_COUNTRY_ID);
        $stateId   = $request->validated('state');

        // Return cities if both country and state are provided
        if ($countryId && $stateId) {
            $cities = Cache::remember("cities_state_{$stateId}_country_{$countryId}", self::CACHE_TTL, function () use ($stateId) {
                return City::query()
                    ->where('state_id', $stateId)
                    ->orderBy('name', 'asc')
                    ->get();
            });

            // return $this->successResponse(CityResource::collection($cities));
        }

        // Return states if only country is provided
        if ($countryId) {
            $states = Cache::remember("states_country_{$countryId}", self::CACHE_TTL, function () use ($countryId) {
                return State::query()
                    ->where('country_id', $countryId)
                    ->orderBy('name', 'asc')
                    ->get();
            });

            // return $this->successResponse(StateResource::collection($states));
        }

        // No country or state: return all active countries
        $countries = Cache::remember('countries', self::CACHE_TTL, function () use ($request, $countryId) {
            return Country::query()
                ->where('status', 1)
                ->when(!$request->has('country'), function ($query) use ($countryId) {
                    return $query->where('id', $countryId);
                })
                ->orderBy('name', 'asc')
                ->get();
        });

        $locations = [
            'country' => Arr::first($countries), // only for single country based
            'states'  => $states ?? [],
            'cities'  => $cities ?? [],
        ];

        $this->setView('Admin/Locations/Index');
        return $this->successResponse($locations);
    }
}
