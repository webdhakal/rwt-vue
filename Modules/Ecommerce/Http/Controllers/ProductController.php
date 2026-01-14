<?php

namespace Modules\Ecommerce\Http\Controllers;

use App\Base\BaseController as Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Modules\Ecommerce\Entities\Attribute;
use Modules\Ecommerce\Entities\Category;
use Modules\Ecommerce\Entities\Product;
use Modules\Ecommerce\Interfaces\ProductRepositoryInterface;
use Modules\Ecommerce\Interfaces\BrandRepositoryInterface;
use Modules\Ecommerce\Http\Requests\ProductRequest;
use Modules\Ecommerce\Transformers\AttributeResource;
use Modules\Ecommerce\Transformers\CategoryResource;
use Modules\Ecommerce\Transformers\ProductCollection;
use Modules\Ecommerce\Transformers\ProductResource;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class ProductController extends Controller
{
    public function __construct(protected ProductRepositoryInterface $productRepository, protected BrandRepositoryInterface $brandRepository) {}

    public function index()
    {
        $products = $this->productRepository->all();
        $payload = new ProductCollection($products);

        $filters = request()->only(['search', 'status', 'category']);

        $this->setView('Backend/Product/Index');
        $this->setMessage('Product fetched successfully');

        return $this->listResponse($payload, compact('filters'));
    }

    public function create()
    {
        $allCategories = CategoryResource::collection(Category::tree());
        $defaultAttributes = Attribute::with('attribute_values')->where('active', 1)->get();
        $preparedAttributes = AttributeResource::collection($defaultAttributes);

        return Inertia::render('Backend/Product/Create', [
            'categories'         => $allCategories,
            'default_attributes' => $preparedAttributes,
        ]);
    }

    public function edit($id)
    {
        if (isUuid($id)) {
            $product = $this->productRepository->findByUuid($id);
        } else {
            $product = $this->productRepository->findBySlug($id);
        }

        $allCategories      = CategoryResource::collection(Category::tree());
        $selectedCategories = $product->getRelation('categories')->pluck('uuid');
        $defaultAttributes  = Attribute::with('attribute_values')->where('active', 1)->get();
        $preparedAttributes = AttributeResource::collection($defaultAttributes);

        $payload = new ProductResource($product);

        $this->setView('Backend/Product/Edit');
        $this->setMessage('Product fetched successfully');

        $this->setCompact([
            'categories'         => $allCategories,
            'selectedCategories' => $selectedCategories,
            'defaultAttributes'  => $preparedAttributes,
        ]);

        return $this->successResponse($payload);
    }

    public function store(ProductRequest $request)
    {
        $product = $this->productRepository->store($request);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $product->meta()->updateOrCreate(
                    ['metaable_id' => $product->id, 'metaable_type' => Product::class],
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

        $payload = new ProductResource($product);

        $this->setMessage('Product created successfully');
        return $this->createdResponse($payload);
    }

    public function show($id)
    {
        if (isUuid($id)) {
            $product = $this->productRepository->findByUuid($id);
        } else {
            $product = $this->productRepository->findBySlug($id);

            if (!$product) {
                $product = $this->productRepository->findByCode($id);
            }
        }

        $payload = new ProductResource($product);

        $this->setView('Backend/Product/Details');
        $this->setMessage('Product fetched successfully');

        return $this->showResponse($payload);
    }

    public function update(ProductRequest $request, $id)
    {
        if (isUuid($id)) {
            $id = $this->productRepository->findByUuid($id)->uuid;
        } else {
            $id = $this->productRepository->findBySlug($id)->uuid;
        }

        $product = $this->productRepository->update($request, $id);

        // SEO Meta Management
        if ($request->has('seo')) {
            $seoData = $request->seo;
            if (!empty($seoData['title']) || !empty($seoData['description']) || !empty($seoData['keywords'])) {
                $product->meta()->updateOrCreate(
                    ['metaable_id' => $product->id, 'metaable_type' => Product::class],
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

        $payload = new ProductResource($product);

        $this->setMessage('Product updated successfully');
        return $this->updatedResponse($payload);
    }

    public function destroy($id)
    {
        if (isUuid($id)) {
            $product = $this->productRepository->findByUuid($id);
        } else {
            $product = $this->productRepository->findBySlug($id);
        }

        $product->delete();

        $this->setMessage('Product deleted successfully');
        return $this->deletedResponse($id);
    }

    public function getSidebarHavingProducts()
    {
        $sidebarData = $this->productRepository->getSidebarHavingProducts();

        $this->setMessage('Product Sidebar fetched successfully');
        $this->setKey('data');
        return $this->listResponse($sidebarData);
    }
}
