<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\BannerRepositoryInterface;
use Modules\General\Http\Requests\BannerRequest;
use Modules\General\Transformers\BannerCollection;
use Modules\General\Transformers\BannerResource;

class BannerController extends Controller
{
    public function __construct(protected BannerRepositoryInterface $bannerRepository) {}

    public function index()
    {
        $banners = $this->bannerRepository->all();
        $payload = new BannerCollection($banners);

        $this->setView('Backend/Banner/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $this->setView('Backend/Banner/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $this->setView('Backend/Banner/Create');
        $banner = $this->bannerRepository->findOne($id);
        $payload = new BannerResource($banner);

        return $this->editResponse($payload);
    }

    public function store(BannerRequest $request)
    {
        $banner = $this->bannerRepository->store($request);
        $payload = new BannerResource($banner);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $banner = $this->bannerRepository->findByUuid($uuid);
        $payload = new BannerResource($banner);

        return $this->showResponse($payload);
    }

    public function update(BannerRequest $request, $uuid)
    {
        $banner = $this->bannerRepository->update($request, $uuid);
        $payload = new BannerResource($banner);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->bannerRepository->destroy($uuid);

        $this->setMessage(__('Banner Delete Success...'));
        return $this->deletedResponse();
    }
}
