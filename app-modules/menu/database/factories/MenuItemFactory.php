<?php

namespace Modules\Menu\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Menu\Models\MenuItem;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    protected $model = MenuItem::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
            'image' => null,
            'price' => fake()->numberBetween(1000, 50000),
            'is_available' => true,
            'preparation_minutes' => fake()->optional()->numberBetween(5, 45),
        ];
    }

    public function soldOut(): static
    {
        return $this->state(['is_available' => false]);
    }
}
