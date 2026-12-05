<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Enums\CategorySegment;
use App\Exceptions\DomainException;
use App\Filament\Resources\Categories\CategoryResource;
use App\Services\Admin\CatalogAdminService;
use App\Services\Catalog\CategoryService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateCategory extends CreateRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $segment = $data['segment'] instanceof CategorySegment
            ? $data['segment']
            : CategorySegment::from((string) $data['segment']);

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        try {
            app(CatalogAdminService::class)->assertValidCategoryParent(null, $parentId, $segment);
        } catch (DomainException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $this->halt();
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        CategoryService::clearCache();
    }
}
