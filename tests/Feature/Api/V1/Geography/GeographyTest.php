<?php

namespace Tests\Feature\Api\V1\Geography;

use App\Enums\ErrorCode;
use App\Models\City;
use App\Models\Province;
use Database\Seeders\GeographySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeographyTest extends TestCase
{
    use RefreshDatabase;

    public function test_provinces_and_cities_return_only_active_records_and_404_for_inactive_province(): void
    {
        $tehran = Province::factory()->create(['name' => 'تهران', 'sort_order' => 1, 'is_active' => true]);
        $inactiveProvince = Province::factory()->inactive()->create(['name' => 'غیرفعال']);

        $activeCity = City::factory()->create(['province_id' => $tehran->id, 'name' => 'تهران', 'sort_order' => 1]);
        City::factory()->inactive()->create(['province_id' => $tehran->id, 'name' => 'شهر غیرفعال']);

        $this->getJson('/api/v1/provinces')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $tehran->id)
            ->assertJsonPath('data.0.name', 'تهران');

        $this->getJson('/api/v1/provinces/'.$tehran->id.'/cities')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $activeCity->id)
            ->assertJsonPath('data.0.name', 'تهران');

        $this->getJson('/api/v1/provinces/'.$inactiveProvince->id.'/cities')
            ->assertNotFound()
            ->assertJsonPath('error.code', ErrorCode::NotFound->value);
    }

    public function test_geography_seeder_populates_31_provinces_and_434_major_cities_idempotently(): void
    {
        $this->seed(GeographySeeder::class);
        $this->seed(GeographySeeder::class);

        $this->assertDatabaseCount('provinces', 31);
        $this->assertDatabaseCount('cities', 434);

        $provincesResponse = $this->getJson('/api/v1/provinces')->assertOk();
        $provincesResponse->assertJsonCount(31, 'data');

        $tehran = Province::query()->where('slug', 'tehran')->firstOrFail();

        $this->getJson('/api/v1/provinces/'.$tehran->id.'/cities')
            ->assertOk()
            ->assertJsonCount(16, 'data')
            ->assertJsonFragment(['name' => 'تهران'])
            ->assertJsonFragment(['name' => 'شهریار']);
    }
}
