<?php

namespace Database\Factories;

use App\Models\MenuItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MenuItem>
 */
class MenuItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'label' => fake()->words(2, true),
            'url' => fake()->optional(0.7)->url(),
            'icon' => fake()->optional(0.5)->word(),
            'order' => fake()->numberBetween(0, 10),
            'active' => true,
            'parent_id' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['active' => false]);
    }

    public function childOf(MenuItem $parent): static
    {
        return $this->state(['parent_id' => $parent->id]);
    }
}
