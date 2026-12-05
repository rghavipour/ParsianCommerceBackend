<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\City;
use App\Models\Province;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => 'انبار مرکزی',
            'province_id' => Province::factory(),
            'city_id' => City::factory(),
            'postal_code' => fake()->numerify('##########'),
            'address_line' => fake()->streetAddress(),
            'receiver_name' => fake()->name(),
            'receiver_mobile' => '09'.fake()->numerify('#########'),
            'is_default' => false,
        ];
    }
}
