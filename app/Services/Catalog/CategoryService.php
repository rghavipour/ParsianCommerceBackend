<?php

namespace App\Services\Catalog;

use App\Enums\CategorySegment;
use App\Models\Category;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class CategoryService
{
    /**
     * @return Collection<int, Category>
     */
    public function getTree(?CategorySegment $segment = null): Collection
    {
        $cacheKey = 'parsian:catalog:categories:'.($segment?->value ?? 'all');
        $ttl = (int) config('parsian.catalog.cache_ttl_seconds', 3600);

        return Cache::remember($cacheKey, $ttl, function () use ($segment): Collection {
            return Category::query()
                ->active()
                ->whereNull('parent_id')
                ->forSegment($segment)
                ->ordered()
                ->with([
                    'activeChildren' => fn ($query) => $query->with([
                        'activeChildren' => fn ($nested) => $nested->ordered(),
                    ]),
                ])
                ->get();
        });
    }

    public function findActiveBySlugOrFail(string $slug): Category
    {
        return Category::query()
            ->active()
            ->where('slug', $slug)
            ->with([
                'activeChildren' => fn ($query) => $query->with([
                    'activeChildren' => fn ($nested) => $nested->ordered(),
                ]),
            ])
            ->firstOrFail();
    }

    /**
     * @return list<int>
     */
    public function descendantIds(int $categoryId): array
    {
        $categories = Category::query()
            ->active()
            ->get(['id', 'parent_id'])
            ->groupBy('parent_id');

        $ids = [];
        $queue = [$categoryId];

        while ($queue !== []) {
            $current = array_shift($queue);

            if (in_array($current, $ids, true)) {
                continue;
            }

            $ids[] = $current;

            foreach ($categories->get($current, collect()) as $child) {
                $queue[] = (int) $child->id;
            }
        }

        return $ids;
    }

    public static function clearCache(): void
    {
        Cache::forget('parsian:catalog:categories:all');
        Cache::forget('parsian:catalog:categories:'.CategorySegment::Industrial->value);
        Cache::forget('parsian:catalog:categories:'.CategorySegment::Automotive->value);
    }
}
