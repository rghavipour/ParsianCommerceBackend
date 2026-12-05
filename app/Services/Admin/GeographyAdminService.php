<?php

namespace App\Services\Admin;

use App\Services\Geography\GeographyService;

class GeographyAdminService
{
    public function clearPublicCache(?int $provinceId = null): void
    {
        GeographyService::clearCache($provinceId);
    }
}
