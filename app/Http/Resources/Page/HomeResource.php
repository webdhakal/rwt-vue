<?php

namespace App\Http\Resources\Page;

use App\Base\BaseJsonResource as JsonResource;
use Illuminate\Http\Request;
use Modules\Ecommerce\Transformers\Frontend\ProductResource;
use Modules\Ecommerce\Transformers\BrandResource;
use Modules\Ecommerce\Transformers\CategoryResource;
use Modules\General\Transformers\Frontend\BannerResource;
use Modules\General\Transformers\Frontend\PageResource;
use Modules\General\Transformers\Frontend\SectionResource;
use Modules\General\Transformers\SiteSettingResource;

class HomeResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            // 'page'                         => PageResource::make($this->page),
            'banners'                      => BannerResource::collection($this->banners),
            'featured_products'            => SectionResource::collection($this->featuredProducts),
            'products_grouped_by_category' => $this->productsGroupedByCategory ?? []
        ];
    }
}
