<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\PostRepositoryInterface;
use Modules\General\Http\Requests\PostRequest;
use Modules\General\Transformers\PostCollection;
use Modules\General\Transformers\PostResource;

class PostController extends Controller
{
    public function __construct(protected PostRepositoryInterface $postRepository) {}

    public function index()
    {
        $posts = $this->postRepository->all();
        //$payload = new PostCollection($posts);

        $this->setView('admin/post/index');
        return $this->listResponse($posts);
    }

    public function create()
    {
        $this->setView('admin/post/create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $post = $this->postRepository->findOne($id);
        $payload = new PostResource($post);

        $this->setView('admin/post/edit');
        return $this->editResponse($payload);
    }

    public function store(PostRequest $request)
    {
        $post = $this->postRepository->store($request);
        $payload = new PostResource($post);

        $this->setRoute('community');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $post = $this->postRepository->findByUuid($uuid);
        $payload = new PostResource($post);

        return $this->showResponse($payload);
    }

    public function update(PostRequest $request, $uuid)
    {
        if ($request->has('type')) {
            $post = $this->postRepository->updateLikeDislike($request, $uuid);
        } else {
            $post = $this->postRepository->update($request, $uuid);
        }

        $payload = new PostResource($post);

        $this->setRoute('community');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->postRepository->destroy($uuid);

        $this->setRoute('community');
        $this->setMessage(__('Post Delete Success...'));
        return $this->deletedResponse();
    }
}
