<?php

namespace Database\Factories;

use App\Enums\CategorySegment;
use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Category>
 */
class CategoryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->unique()->words(2, true);

        return [
            'parent_id' => null,
            'segment' => CategorySegment::Industrial,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->numberBetween(100, 99999),
            'icon_path' => null,
            'display_order' => fake()->numberBetween(0, 50),
            'is_active' => true,
        ];
    }

    public function automotive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'segment' => CategorySegment::Automotive,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }
}
