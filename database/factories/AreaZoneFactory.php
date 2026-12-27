<?php

namespace Database\Factories;

use App\Models\AreaZone;
use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AreaZone>
 */
class AreaZoneFactory extends Factory
{
    protected $model = AreaZone::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'location_id' => Location::factory(),
            'code' => 'ZONE-'.fake()->unique()->numerify('####'),
            'name' => 'Zona '.fake()->words(2, true),
            'description' => fake()->sentence(),
            'block_coordinates' => fake()->latitude().', '.fake()->longitude(),
            'operating_hours_start' => '08:00:00',
            'operating_hours_end' => '17:00:00',
            'pic_name' => fake()->name(),
            'pic_contact_phone' => fake()->numerify('08##########'),
            'coverage_notes' => fake()->sentence(),
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the area zone is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
