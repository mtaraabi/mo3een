<?php

namespace Database\Factories;

use App\Models\Attachment;
use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Attachment>
 */
class AttachmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'task_id' => Task::factory(),
            'disk' => config('attachments.disk'),
            'path' => 'attachments/test/'.Str::uuid().'.pdf',
            'name' => fake()->word().'.pdf',
            'mime_type' => 'application/pdf',
            'size' => 120_000,
            'original_size' => 120_000,
        ];
    }
}
