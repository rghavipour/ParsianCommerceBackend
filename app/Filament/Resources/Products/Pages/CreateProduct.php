<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Admin\CatalogAdminService;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function afterCreate(): void
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $rawState = $this->form->getRawState();

        /** @var list<int> $categoryIds */
        $categoryIds = array_map('intval', (array) ($rawState['category_ids'] ?? []));
        $primaryCategoryId = isset($rawState['primary_category_id']) ? (int) $rawState['primary_category_id'] : null;

        /** @var list<array{unit_id: int, is_default?: bool, conversion_rate?: float|string}> $unitRows */
        $unitRows = array_values((array) ($rawState['unit_rows'] ?? []));

        app(CatalogAdminService::class)->syncProductRelations($product, $categoryIds, $primaryCategoryId, $unitRows);
    }
}
