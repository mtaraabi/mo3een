<?php

namespace Database\Factories;

use App\Enums\SprintStatus;
use App\Models\Sprint;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Sprint>
 */
class SprintFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Sprint '.fake()->monthName(),
            'goal' => null,
            'starts_on' => today(),
            'ends_on' => today()->addDays(13),
            'status' => SprintStatus::Planned,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => ['status' => SprintStatus::Active, 'started_at' => now()]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => SprintStatus::Closed, 'closed_at' => now()]);
    }
}
