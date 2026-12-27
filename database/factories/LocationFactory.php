<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'code' => 'LOC-'.fake()->unique()->numerify('####'),
            'name' => fake()->city(),
            'region' => fake()->state(),
            'address' => fake()->address(),
            'description' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the location is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    /**
     * Attach the location to a parent location.
     */
    public function withParent(Location|int $parent): static
    {
        $parentId = $parent instanceof Location ? $parent->id : $parent;

        return $this->state(fn (array $attributes) => [
            'parent_id' => $parentId,
        ]);
    }
}
