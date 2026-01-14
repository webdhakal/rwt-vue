<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\SiteSettingRepositoryInterface;
use Modules\General\Http\Requests\SiteSettingRequest;
use Modules\General\Transformers\SiteSettingCollection;
use Modules\General\Transformers\SiteSettingResource;

class SiteSettingController extends Controller
{
    public function __construct(protected SiteSettingRepositoryInterface $sitesettingRepository) {}

    public function index()
    {
        $sitesettings = $this->sitesettingRepository->first();
        $payload = SiteSettingResource::make($sitesettings);

        $this->setView('Backend/SiteSetting/Index');
        $this->setMessage(__('SiteSettings fetched successfully'));

        return $this->listResponse($payload);
    }

    public function update(SiteSettingRequest $request, $uuid)
    {
        $sitesetting = $this->sitesettingRepository->update($request, $uuid);
        $payload = new SiteSettingResource($sitesetting);

        $this->setMessage(__('SiteSetting updated successfully'));
        return $this->updatedResponse($payload);
    }
}
