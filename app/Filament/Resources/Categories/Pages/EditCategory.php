<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Enums\CategorySegment;
use App\Exceptions\DomainException;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use App\Services\Admin\CatalogAdminService;
use App\Services\Catalog\CategoryService;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        /** @var Category $category */
        $category = $this->getRecord();
        $segment = $data['segment'] instanceof CategorySegment
            ? $data['segment']
            : CategorySegment::from((string) $data['segment']);

        $parentId = isset($data['parent_id']) ? (int) $data['parent_id'] : null;

        try {
            app(CatalogAdminService::class)->assertValidCategoryParent($category, $parentId, $segment);
        } catch (DomainException $exception) {
            Notification::make()->danger()->title($exception->getMessage())->send();
            $this->halt();
        }

        return $data;
    }

    protected function afterSave(): void
    {
        CategoryService::clearCache();
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->requiresConfirmation()
                ->action(function (Category $record): void {
                    try {
                        app(CatalogAdminService::class)->deleteCategory($record);
                        $this->redirect(CategoryResource::getUrl('index'));
                    } catch (DomainException $exception) {
                        Notification::make()->danger()->title($exception->getMessage())->send();
                    }
                }),
        ];
    }
}
