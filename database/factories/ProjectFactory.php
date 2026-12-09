<?php

namespace Database\Factories;

use App\Enums\Color;
use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->words(3, true),
            'description' => null,
            'color' => Color::Violet,
            'visibility' => ProjectVisibility::Public,
            'default_view' => 'list',
            'review_required' => false,
            'owner_id' => User::factory(),
        ];
    }

    public function private(): static
    {
        return $this->state(fn (array $attributes) => ['visibility' => ProjectVisibility::Private]);
    }

    /**
     * Attach the owner as a project member with the owner role after creating.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            $project->members()->syncWithoutDetaching([$project->owner_id => ['role' => ProjectRole::Owner->value]]);
        });
    }
}
