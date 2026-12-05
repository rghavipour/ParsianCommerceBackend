<?php

namespace App\Services\Catalog;

use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class UnitService
{
    /**
     * Retrieve cached active measurement units.
     *
     * @return Collection<int, Unit>
     */
    public function getActiveUnits(): Collection
    {
        $ttl = (int) config('parsian.catalog.cache_ttl_seconds', 3600);

        return Cache::remember('parsian:catalog:units', $ttl, function (): Collection {
            return Unit::query()
                ->active()
                ->orderBy('id')
                ->get();
        });
    }

    public static function clearCache(): void
    {
        Cache::forget('parsian:catalog:units');
    }
}
