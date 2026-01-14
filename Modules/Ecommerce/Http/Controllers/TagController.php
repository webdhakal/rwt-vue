<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Ecommerce\Interfaces\TagRepositoryInterface;
use Modules\Ecommerce\Http\Requests\TagRequest;
use Modules\Ecommerce\Transformers\TagCollection;
use Modules\Ecommerce\Transformers\TagResource;

class TagController extends Controller
{
    public function __construct(protected TagRepositoryInterface $tagRepository) {}

    public function index()
    {
        $tags = $this->tagRepository->all();
        $payload = new TagCollection($tags);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $tag = $this->tagRepository->findOne($id);
        $payload = new TagResource($tag);

        return $this->editResponse($payload);
    }

    public function store(TagRequest $request)
    {
        $tag = $this->tagRepository->store($request);
        $payload = new TagResource($tag);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $tag = $this->tagRepository->findByUuid($uuid);
        $payload = new TagResource($tag);

        return $this->showResponse($payload);
    }

    public function update(TagRequest $request, $uuid)
    {
        $tag = $this->tagRepository->update($request, $uuid);
        $payload = new TagResource($tag);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->tagRepository->destroy($uuid);

        $this->setMessage(__('Tag Delete Success...'));
        return $this->deletedResponse();
    }
}
