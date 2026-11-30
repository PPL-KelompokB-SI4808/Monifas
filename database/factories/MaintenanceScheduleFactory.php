<?php

namespace Database\Factories;

use App\Enums\ScheduleInterval;
use App\Models\Facility;
use App\Models\MaintenanceSchedule;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MaintenanceSchedule>
 */
class MaintenanceScheduleFactory extends Factory
{
    protected $model = MaintenanceSchedule::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $intervalType = fake()->randomElement(ScheduleInterval::cases());
        $startDate = today();

        return [
            'facility_id' => Facility::factory(),
            'created_by' => User::factory(),
            'title' => fake()->sentence(4),
            'description' => fake()->optional()->paragraph(),
            'interval_type' => $intervalType,
            'interval_days' => $intervalType->days(),
            'start_date' => $startDate,
            'end_date' => null,
            'next_due_date' => $intervalType->nextDateFrom($startDate),
            'last_completed_at' => null,
            'is_active' => true,
        ];
    }

    /**
     * Indicate that the schedule is overdue.
     */
    public function overdue(): static
    {
        return $this->state(fn () => [
            'next_due_date' => today()->subDay(),
        ]);
    }

    /**
     * Indicate that the schedule is inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn () => [
            'is_active' => false,
        ]);
    }
}
