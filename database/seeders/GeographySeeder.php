<?php

namespace Database\Seeders;

use App\Models\City;
use App\Models\Province;
use App\Services\Geography\GeographyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class GeographySeeder extends Seeder
{
    /**
     * Seed Iran's 31 provinces and 434 major county-center cities (sourced from ahmadazizi/iran-cities, MIT).
     */
    public function run(): void
    {
        $path = database_path('data/iran_provinces_cities.json');
        $raw = file_get_contents($path);

        if ($raw === false) {
            throw new RuntimeException('Unable to read geography dataset at '.$path);
        }

        /** @var list<array{name: string, slug: string, sort_order: int, cities: list<string>}> $provinces */
        $provinces = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($provinces): void {
            foreach ($provinces as $item) {
                $province = Province::query()->updateOrCreate(
                    ['slug' => $item['slug']],
                    [
                        'name' => $item['name'],
                        'is_active' => true,
                        'sort_order' => $item['sort_order'],
                    ],
                );

                foreach ($item['cities'] as $index => $cityName) {
                    City::query()->updateOrCreate(
                        [
                            'province_id' => $province->id,
                            'name' => $cityName,
                        ],
                        [
                            'is_active' => true,
                            'sort_order' => $index + 1,
                        ],
                    );
                }

                GeographyService::clearCache((int) $province->id);
            }
        });

        GeographyService::clearCache();
    }
}
