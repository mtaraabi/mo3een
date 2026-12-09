<?php

namespace Database\Factories;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Task>
 */
class TaskFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'section_id' => null,
            'title' => fake()->sentence(4),
            'description' => null,
            'status' => TaskStatus::New,
            'priority' => TaskPriority::Medium,
            'due_date' => null,
            'section_position' => 0,
            'status_position' => 0,
        ];
    }
}
