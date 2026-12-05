<?php

namespace App\Http\Resources\Api\V1\Catalog;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Category
 */
class CategoryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->id,
            'parent_id' => $this->parent_id !== null ? (int) $this->parent_id : null,
            'segment' => $this->segment->value,
            'title' => (string) $this->title,
            'slug' => (string) $this->slug,
            'icon_path' => $this->icon_path,
            'display_order' => (int) $this->display_order,
            'is_primary' => $this->whenPivotLoaded('category_product', fn (): bool => (bool) $this->pivot->is_primary),
            'children' => self::collection($this->whenLoaded('activeChildren')),
        ];
    }
}
