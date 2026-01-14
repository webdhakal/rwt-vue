<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Interfaces\CategoryRepositoryInterface;
use Modules\Ecommerce\Http\Requests\CategoryRequest;
use Modules\Ecommerce\Transformers\CategoryCollection;
use Modules\Ecommerce\Transformers\CategoryResource;

class CategoryController extends Controller
{
    public function __construct(protected CategoryRepositoryInterface $categoryRepository) {}

    public function index()
    {
        $categories = $this->categoryRepository->all();
        $payload    = new CategoryCollection($categories);

        $subCategories = $this->categoryRepository->getChildCategories();

        $this->setView('Backend/Category/Index');
        $this->setMessage(__('Category fetched successfully'));
        $this->setCompact([
            'subCategories' => $subCategories,
            'filters' => request()->all(['search']),
        ]);

        return $this->listResponse($payload);
    }

    public function create()
    {
        return $this->createResponse();
    }

    public function edit($id)
    {
        $category = $this->categoryRepository->findOne($id);
        $payload = new CategoryResource($category);

        return $this->editResponse($payload);
    }

    public function store(CategoryRequest $request)
    {
        $category = $this->categoryRepository->store($request);

        if ($request->has('subCategories')) {
            $this->categoryRepository->handleParentId($request, $category);
        }

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $category->meta()->updateOrCreate(
                    ['metaable_id' => $category->id, 'metaable_type' => Category::class],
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

        $payload = new CategoryResource($category);

        return $this->createdResponse($payload);
    }

    public function show($id)
    {
        if (isUuid($id)) {
            $category = $this->categoryRepository->findByUuid($id);
        } else {
            $category = $this->categoryRepository->findBySlug($id);
        }

        $payload = new CategoryResource($category);

        return $this->showResponse($payload);
    }

    public function update(CategoryRequest $request, $id)
    {
        // if not UUID i.e. only from slug
        if (!isUuid($id)) {
            $id = $this->categoryRepository->findBySlug($id)->uuid;
        }

        $category = $this->categoryRepository->update($request, $id);

        if ($request->has('subCategories')) {
            $this->categoryRepository->handleParentId($request, $category);
        }

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $category->meta()->updateOrCreate(
                    ['metaable_id' => $category->id, 'metaable_type' => Category::class],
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

        $payload = new CategoryResource($category);

        return $this->updatedResponse($payload);
    }

    public function destroy($id)
    {
        if (isUuid($id)) {
            $category = $this->categoryRepository->findByUuid($id);
        } else {
            $category = $this->categoryRepository->findBySlug($id);
        }

        $category->delete();

        $this->setMessage(__('Category Delete Success...'));
        return $this->deletedResponse();
    }
}
