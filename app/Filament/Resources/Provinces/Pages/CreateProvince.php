<?php

namespace App\Filament\Resources\Provinces\Pages;

use App\Filament\Resources\Provinces\ProvinceResource;
use App\Services\Admin\GeographyAdminService;
use Filament\Resources\Pages\CreateRecord;

class CreateProvince extends CreateRecord
{
    protected static string $resource = ProvinceResource::class;

    protected function afterCreate(): void
    {
        app(GeographyAdminService::class)->clearPublicCache((int) $this->getRecord()->getKey());
    }
}
