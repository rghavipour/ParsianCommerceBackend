<?php

namespace App\Http\Resources\Api\V1\Catalog;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'code' => $this->code,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'specs' => $this->specs ?? [],
            'image' => new ProductMediaResource($this->whenLoaded('imageFile')),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'units' => ProductUnitResource::collection($this->whenLoaded('units')),
        ];
    }
}
