<?php

namespace App\Services\Admin;

use App\Enums\CategorySegment;
use App\Enums\ErrorCode;
use App\Exceptions\DomainException;
use App\Models\CartItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\Unit;
use App\Services\Catalog\CategoryService;
use App\Services\Catalog\UnitService;
use Illuminate\Support\Facades\DB;

class CatalogAdminService
{
    /**
     * Validate parent category segment match and cycle absence (§6.6).
     */
    public function assertValidCategoryParent(?Category $category, ?int $parentId, CategorySegment $segment): void
    {
        if ($parentId === null) {
            return;
        }

        if ($category !== null && $category->id === $parentId) {
            throw new DomainException(ErrorCode::ValidationError, (string) __('admin.notifications.category_parent_invalid'));
        }

        $parent = Category::query()->find($parentId);

        if ($parent === null || $parent->segment !== $segment) {
            throw new DomainException(ErrorCode::ValidationError, (string) __('admin.notifications.category_parent_invalid'));
        }

        if ($category === null) {
            return;
        }

        $cursor = $parent;
        $visited = [$category->id];

        while ($cursor !== null) {
            if (in_array($cursor->id, $visited, true)) {
                throw new DomainException(ErrorCode::ValidationError, (string) __('admin.notifications.category_parent_invalid'));
            }

            $visited[] = $cursor->id;
            $cursor = $cursor->parent_id !== null ? Category::query()->find($cursor->parent_id) : null;
        }
    }

    /**
     * Delete a category only when it has no child categories or attached products (§6.6).
     */
    public function deleteCategory(Category $category): void
    {
        if ($category->children()->exists() || $category->products()->exists()) {
            throw new DomainException(ErrorCode::InvalidState, (string) __('admin.notifications.category_has_children_or_products'));
        }

        $category->delete();
        CategoryService::clearCache();
    }

    /**
     * Delete a unit only when unused; otherwise deactivate it (§6.6).
     *
     * @return bool True if deleted, false if deactivated instead.
     */
    public function deleteOrDeactivateUnit(Unit $unit): bool
    {
        $inUse = $unit->products()->exists()
            || CartItem::query()->where('unit_id', $unit->id)->exists();

        if ($inUse) {
            $unit->update(['is_active' => false]);
            UnitService::clearCache();

            return false;
        }

        $unit->delete();
        UnitService::clearCache();

        return true;
    }

    /**
     * Soft-delete a product and remove it from active inquiry carts (§6.6).
     */
    public function softDeleteProduct(Product $product): void
    {
        DB::transaction(function () use ($product): void {
            CartItem::query()->where('product_id', $product->id)->delete();
            $product->delete();
        });
    }

    /**
     * Sync product categories and units from structured Filament form selections.
     *
     * @param  list<int>  $categoryIds
     * @param  list<array{unit_id: int, is_default?: bool, conversion_rate?: float|string}>  $unitRows
     */
    public function syncProductRelations(Product $product, array $categoryIds, ?int $primaryCategoryId, array $unitRows): void
    {
        DB::transaction(function () use ($product, $categoryIds, $primaryCategoryId, $unitRows): void {
            $uniqueCatIds = array_values(array_unique(array_map('intval', $categoryIds)));

            if ($primaryCategoryId !== null && ! in_array($primaryCategoryId, $uniqueCatIds, true)) {
                $uniqueCatIds[] = $primaryCategoryId;
            }

            $resolvedPrimary = $primaryCategoryId ?? ($uniqueCatIds[0] ?? null);
            $categoryPivot = [];

            foreach ($uniqueCatIds as $catId) {
                $categoryPivot[$catId] = ['is_primary' => $catId === $resolvedPrimary];
            }

            $product->categories()->sync($categoryPivot);

            $unitPivot = [];
            $hasDefault = false;

            foreach ($unitRows as $row) {
                $unitId = (int) ($row['unit_id'] ?? 0);

                if ($unitId <= 0) {
                    continue;
                }

                $isDefault = (bool) ($row['is_default'] ?? false) && ! $hasDefault;

                if ($isDefault) {
                    $hasDefault = true;
                }

                $unitPivot[$unitId] = [
                    'is_default' => $isDefault,
                    'conversion_rate' => (float) ($row['conversion_rate'] ?? 1.0),
                ];
            }

            if ($unitPivot !== [] && ! $hasDefault) {
                $firstUnitId = array_key_first($unitPivot);
                $unitPivot[$firstUnitId]['is_default'] = true;
            }

            $product->units()->sync($unitPivot);
        });
    }
}
