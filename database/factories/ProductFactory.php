<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'پیچ شش‌گوش '.fake()->unique()->bothify('M##x##');

        return [
            'code' => strtoupper(fake()->unique()->bothify('DIN-####')),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 99999),
            'specs' => [
                'standard' => 'DIN 933',
                'grade' => '8.8',
                'diameter' => 'M10',
                'length' => '40mm',
                'coating' => 'گالوانیزه سرد',
            ],
            'description' => fake()->sentence(),
            'image_file_id' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
