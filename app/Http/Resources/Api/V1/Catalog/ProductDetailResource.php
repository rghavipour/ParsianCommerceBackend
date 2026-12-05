<?php

namespace App\Http\Resources\Api\V1\Catalog;

use App\Enums\FileCollection;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;

/**
 * @mixin Product
 */
class ProductDetailResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $filesByCollection = $this->relationLoaded('files')
            ? $this->files->groupBy(fn ($file) => (string) $file->pivot->collection)
            : collect();

        return [
            'id' => (int) $this->id,
            'code' => $this->code,
            'name' => (string) $this->name,
            'slug' => (string) $this->slug,
            'specs' => $this->specs ?? [],
            'description' => $this->description,
            'image' => new ProductMediaResource($this->whenLoaded('imageFile')),
            'gallery' => ProductMediaResource::collection($this->collectionFiles($filesByCollection, FileCollection::Gallery)),
            'datasheets' => ProductMediaResource::collection($this->collectionFiles($filesByCollection, FileCollection::Datasheet)),
            'drawings' => ProductMediaResource::collection($this->collectionFiles($filesByCollection, FileCollection::Drawing)),
            'certificates' => ProductMediaResource::collection($this->collectionFiles($filesByCollection, FileCollection::Certificate)),
            'categories' => CategoryResource::collection($this->whenLoaded('categories')),
            'units' => ProductUnitResource::collection($this->whenLoaded('units')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }

    /**
     * @param  Collection<string, Collection<int, mixed>>  $grouped
     * @return Collection<int, mixed>
     */
    private function collectionFiles(Collection $grouped, FileCollection $collection): Collection
    {
        return $grouped->get($collection->value, collect());
    }
}
