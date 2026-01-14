<?php

namespace Modules\General\Http\Controllers;

use App\Base\BaseController as Controller;

use Modules\General\Interfaces\PageRepositoryInterface;
use Modules\General\Http\Requests\PageRequest;
use Modules\General\Transformers\PageCollection;
use Modules\General\Transformers\PageResource;

class PageController extends Controller
{
    public function __construct(protected PageRepositoryInterface $pageRepository) {}

    public function index()
    {
        $pages = $this->pageRepository->all(['meta']);
        $payload = new PageCollection($pages);

        $this->setView('Backend/Pages/Index');

        return $this->listResponse($payload);
    }

    public function create()
    {
        $parentPages = $this->pageRepository->all();

        $this->setView('Backend/Pages/Create');
        return $this->createResponse(['parentPages' => $parentPages]);
    }

    public function edit($id)
    {
        $page = $this->pageRepository->findOne($id);
        $page->load('meta');
        $parentPages = $this->pageRepository->all();

        $this->setView('Backend/Pages/Edit');

        return $this->editResponse([
            'page' => new PageResource($page),
            'parentPages' => $parentPages
        ]);
    }

    public function store(PageRequest $request)
    {
        $page = $this->pageRepository->store($request);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $page->meta()->updateOrCreate(
                    ['metaable_id' => $page->id, 'metaable_type' => \Modules\General\Entities\Page::class],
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

        $payload = new PageResource($page);

        return $this->createdResponse($payload);
    }

    public function show($id)
    {
        $page = isUuid($id) ? $this->pageRepository->findByUuid($id) : $this->pageRepository->findByTemplate($id);
        $payload = $page
            ? PageResource::collection($page)
            : new PageResource($page);

        return $this->showResponse($payload);
    }

    public function update(PageRequest $request, $uuid)
    {
        $page = $this->pageRepository->update($request, $uuid);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $page->meta()->updateOrCreate(
                    ['metaable_id' => $page->id, 'metaable_type' => \Modules\General\Entities\Page::class],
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

        $payload = new PageResource($page);

        return $this->updatedResponse($payload);
    }

    public function destroy($uuid)
    {
        if (!isUuid($uuid)) {
            $page = $this->pageRepository->findOne($uuid);
        } else {
            $page = $this->pageRepository->destroy($uuid);
        }

        $page->delete();

        $this->setMessage(__('Page Delete Success...'));
        return $this->deletedResponse();
    }
}
