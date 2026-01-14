<?php

namespace Modules\Admin\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\Admin\Interfaces\ForumRepositoryInterface;
use Modules\Admin\Http\Requests\ForumRequest;
use Modules\Admin\Transformers\ForumCollection;
use Modules\Admin\Transformers\ForumResource;

class ForumController extends Controller
{
    public function __construct(protected ForumRepositoryInterface $forumRepository) {}

    public function index()
    {
        $forums = $this->forumRepository->all();
        //$payload = new ForumCollection($forums);

        $this->setView('admin/forum/index');
        return $this->listResponse($forums);
    }

    public function create()
    {
        $this->setView('Backend/Forum/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        $forum = $this->forumRepository->findOne($id);
        $payload = new ForumResource($forum);

        $this->setView('Backend/Forum/Edit');
        return $this->editResponse($payload);
    }

    public function store(ForumRequest $request)
    {
        $forum = $this->forumRepository->store($request);
        $payload = new ForumResource($forum);

        $this->setRoute('admin.forums.index');
        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $forum = $this->forumRepository->findByUuid($uuid);
        $payload = new ForumResource($forum);

        return $this->showResponse($payload);
    }

    public function update(ForumRequest $request, $uuid)
    {
        $forum = $this->forumRepository->update($request, $uuid);
        $payload = new ForumResource($forum);

        $this->setRoute('admin.forums.index');
        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->forumRepository->destroy($uuid);

        $this->setMessage(__('Forum Delete Success...'));
        return $this->deletedResponse();
    }
}
