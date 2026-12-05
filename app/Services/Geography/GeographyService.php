<?php

namespace App\Services\Geography;

use App\Models\City;
use App\Models\Province;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class GeographyService
{
    /**
     * @return Collection<int, Province>
     */
    public function getActiveProvinces(): Collection
    {
        $ttl = (int) config('parsian.catalog.cache_ttl_seconds', 3600);

        return Cache::remember('parsian:geo:provinces', $ttl, function (): Collection {
            return Province::query()
                ->active()
                ->ordered()
                ->get();
        });
    }

    /**
     * @return Collection<int, City>
     */
    public function getActiveCitiesByProvince(int $provinceId): Collection
    {
        $province = Province::query()->active()->findOrFail($provinceId);
        $ttl = (int) config('parsian.catalog.cache_ttl_seconds', 3600);

        return Cache::remember("parsian:geo:province:{$province->id}:cities", $ttl, function () use ($province): Collection {
            return $province->activeCities()->get();
        });
    }

    public static function clearCache(?int $provinceId = null): void
    {
        Cache::forget('parsian:geo:provinces');

        if ($provinceId !== null) {
            Cache::forget("parsian:geo:province:{$provinceId}:cities");
        }
    }
}
