<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\WishlistItemRepositoryInterface;
use Modules\Ecommerce\Http\Requests\WishlistItemRequest;
use Modules\Ecommerce\Transformers\WishlistItemCollection;
use Modules\Ecommerce\Transformers\WishlistItemResource;

class WishlistItemController extends Controller
{
    public function __construct(protected WishlistItemRepositoryInterface $wishlistitemRepository) {}

    public function index()
    {
        $wishlistitems = $this->wishlistitemRepository->all();
        $payload = new WishlistItemCollection($wishlistitems);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $wishlistitem = $this->wishlistitemRepository->findOne($id);
        $payload = new WishlistItemResource($wishlistitem);

        return $this->editResponse($payload);
    }

    public function store(WishlistItemRequest $request)
    {
        $wishlistitem = $this->wishlistitemRepository->store($request);
        $payload = new WishlistItemResource($wishlistitem);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $wishlistitem = $this->wishlistitemRepository->findByUuid($uuid);
        $payload = new WishlistItemResource($wishlistitem);

        return $this->showResponse($payload);
    }

    public function update(WishlistItemRequest $request, $uuid)
    {
        $wishlistitem = $this->wishlistitemRepository->update($request, $uuid);
        $payload = new WishlistItemResource($wishlistitem);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->wishlistitemRepository->destroy($uuid);

        $this->setMessage(__('WishlistItem Delete Success...'));
        return $this->deletedResponse();
    }
}