<?php

namespace App\Filament\Resources\Provinces\Pages;

use App\Filament\Resources\Provinces\ProvinceResource;
use App\Services\Admin\GeographyAdminService;
use Filament\Resources\Pages\EditRecord;

class EditProvince extends EditRecord
{
    protected static string $resource = ProvinceResource::class;

    protected function afterSave(): void
    {
        app(GeographyAdminService::class)->clearPublicCache((int) $this->getRecord()->getKey());
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}
