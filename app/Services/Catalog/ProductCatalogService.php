<?php

namespace App\Services\Catalog;

use App\Enums\CategorySegment;
use App\Models\Category;
use App\Models\Product;
use App\Support\Query\PaginationParams;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ProductCatalogService
{
    public function __construct(
        private readonly CategoryService $categoryService,
    ) {}

    /**
     * Search and paginate active catalog products with distinct multi-category & JSONB spec filters.
     *
     * @param  array{
     *   q?: ?string,
     *   category?: ?string,
     *   include_children?: bool,
     *   segment?: ?CategorySegment,
     *   spec?: array<string, string>
     * }  $filters
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(PaginationParams $pagination, array $filters = []): LengthAwarePaginator
    {
        $query = Product::query()
            ->active()
            ->whereHas('categories', fn (Builder $q) => $q->where('categories.is_active', true))
            ->with([
                'categories' => fn ($q) => $q->where('categories.is_active', true),
                'imageFile',
                'units' => fn ($q) => $q->active(),
            ]);

        if (! empty($filters['q'])) {
            $query->search($filters['q']);
        }

        if (! empty($filters['category'])) {
            $category = Category::query()->active()->where('slug', $filters['category'])->first();

            if ($category === null) {
                $query->whereRaw('1 = 0');
            } else {
                $includeChildren = $filters['include_children'] ?? true;
                $categoryIds = $includeChildren
                    ? $this->categoryService->descendantIds((int) $category->id)
                    : [(int) $category->id];

                $query->whereHas('categories', fn (Builder $q) => $q->whereIn('categories.id', $categoryIds));
            }
        }

        if (! empty($filters['segment']) && $filters['segment'] instanceof CategorySegment) {
            $segment = $filters['segment'];
            $query->whereHas('categories', function (Builder $q) use ($segment): void {
                $q->where('categories.is_active', true)
                    ->where('categories.segment', $segment->value);
            });
        }

        if (! empty($filters['spec']) && is_array($filters['spec'])) {
            $query->filterSpecs($filters['spec']);
        }

        $query
            ->orderBy('products.'.$pagination->sortBy, $pagination->sortDir)
            ->orderBy('products.id', $pagination->sortDir);

        return $query->paginate(
            perPage: $pagination->perPage,
            page: $pagination->page,
        );
    }

    public function findActiveBySlugOrFail(string $slug): Product
    {
        return Product::query()
            ->active()
            ->where('slug', $slug)
            ->whereHas('categories', fn (Builder $q) => $q->where('categories.is_active', true))
            ->with([
                'categories' => fn ($q) => $q->where('categories.is_active', true),
                'imageFile',
                'files',
                'units' => fn ($q) => $q->active(),
            ])
            ->firstOrFail();
    }
}
