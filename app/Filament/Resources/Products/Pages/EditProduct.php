<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Services\Admin\CatalogAdminService;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Product $product */
        $product = $this->getRecord();
        $product->loadMissing(['categories', 'units']);

        $data['category_ids'] = $product->categories->pluck('id')->map(fn ($id): int => (int) $id)->all();
        $primary = $product->categories->first(fn ($cat): bool => (bool) $cat->pivot->is_primary);
        $data['primary_category_id'] = $primary !== null ? (int) $primary->id : ($data['category_ids'][0] ?? null);

        $data['unit_rows'] = $product->units->map(fn ($unit): array => [
            'unit_id' => (int) $unit->id,
            'is_default' => (bool) $unit->pivot->is_default,
            'conversion_rate' => (float) $unit->pivot->conversion_rate,
        ])->values()->all();

        return $data;
    }

    protected function afterSave(): void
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

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->using(fn (Product $record) => app(CatalogAdminService::class)->softDeleteProduct($record)),
            RestoreAction::make(),
        ];
    }
}
