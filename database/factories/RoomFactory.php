<?php

namespace Database\Factories;

use App\Models\Building;
use App\Models\Room;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Room>
 */
class RoomFactory extends Factory
{
    protected $model = Room::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $functionTypes = [
            'Ruang Kelas', 'Laboratorium', 'Perpustakaan', 'Aula', 'Kantor',
            'Ruang Rapat', 'Gudang', 'Toilet', 'Mushola', 'Umum',
        ];

        return [
            'building_id' => Building::factory(),
            'code' => 'RM-'.strtoupper(fake()->unique()->bothify('##??')),
            'name' => 'Ruang '.fake()->words(2, true),
            'floor' => fake()->numberBetween(1, 5),
            'function_type' => fake()->randomElement($functionTypes),
            'capacity' => fake()->optional(0.8)->numberBetween(10, 100),
            'description' => fake()->optional(0.6)->sentence(),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(['is_active' => false]);
    }
}
