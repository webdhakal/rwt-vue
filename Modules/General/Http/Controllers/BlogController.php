<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\BlogRepositoryInterface;
use Modules\General\Http\Requests\BlogRequest;
use Modules\General\Transformers\BlogCollection;
use Modules\General\Transformers\BlogResource;

class BlogController extends Controller
{
    public function __construct(protected BlogRepositoryInterface $blogRepository) {}

    public function index()
    {
        $blogs = $this->blogRepository->all(['meta']);
        $payload = new BlogCollection($blogs);

        $this->setView('Backend/Blog/Index');
        return $this->listResponse($payload);
    }

    public function create()
    {
        $this->setView('Backend/Blog/Create');
        return $this->createResponse();
    }

    public function edit($id)
    {
        if (isUuid($id)) {
            $blog = $this->blogRepository->findByUuid($id);
        } else {
            $blog = $this->blogRepository->findBySlug($id);
        }

        $payload = new BlogResource($blog);

        $this->setView('Backend/Blog/Edit');
        return $this->editResponse($payload);
    }

    public function store(BlogRequest $request)
    {
        $blog = $this->blogRepository->store($request);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $blog->meta()->updateOrCreate(
                    ['metaable_id' => $blog->id, 'metaable_type' => \Modules\General\Entities\Blog::class],
                    [
                        'title' => $seoData['title'] ?? null,
                        'keywords' => $seoData['keywords'] ?? null,
                        'description' => $seoData['description'] ?? null,
                        'robots' => $seoData['robots'] ?? null,
                        'structured_data' => $seoData['structured_data'] ?? null,
                    ]
                );
            }
        }

        $payload = new BlogResource($blog);

        return $this->createdResponse($payload);
    }

    public function show($uuid)
    {
        $blog = $this->blogRepository->findByUuid($uuid);
        $payload = new BlogResource($blog);

        return $this->showResponse($payload);
    }

    public function update(BlogRequest $request, $uuid)
    {
        $blog = $this->blogRepository->update($request, $uuid);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $blog->meta()->updateOrCreate(
                    ['metaable_id' => $blog->id, 'metaable_type' => \Modules\General\Entities\Blog::class],
                    [
                        'title' => $seoData['title'] ?? null,
                        'keywords' => $seoData['keywords'] ?? null,
                        'description' => $seoData['description'] ?? null,
                        'robots' => $seoData['robots'] ?? null,
                        'structured_data' => $seoData['structured_data'] ?? null,
                    ]
                );
            }
        }

        $payload = new BlogResource($blog);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        $this->blogRepository->destroy($uuid);

        $this->setMessage(__('Blog Delete Success...'));
        return $this->deletedResponse();
    }
}
