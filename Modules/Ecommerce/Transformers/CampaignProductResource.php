<?php

namespace Modules\Ecommerce\Transformers;

use Illuminate\Http\Request;
use App\Base\BaseJsonResource as JsonResource;

class CampaignProductResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function appendedResource(Request $request): array
    {
        return [
            'id'             => $this->uuid,
            'product'        => $this->whenLoaded('products', fn($product) => new ProductResource($product)),
            'campaign'       => $this->whenLoaded('campaigns', fn($campaign) => new CampaignResource($campaign)),
            'campaign_price' => $this->campaign_price,
            'units_for_sale' => $this->units_for_sale,
            'start_date'     => $this->start_date,
            'end_date'       => $this->end_date,
        ];
    }
}
