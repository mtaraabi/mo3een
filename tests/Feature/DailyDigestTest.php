<?php

namespace Tests\Feature;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class DailyDigestTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_emails_overdue_and_today_tasks_only_to_people_who_have_them(): void
    {
        Notification::fake();

        $busy = $this->userWithPermissions(['projects.view']);
        $free = User::factory()->create();

        $overdue = Task::factory()->create(['due_date' => today()->subDays(2)]);
        $today = Task::factory()->create(['due_date' => today()]);
        $later = Task::factory()->create(['due_date' => today()->addDays(3)]);
        $done = Task::factory()->create(['due_date' => today()->subDay(), 'status' => TaskStatus::Done]);

        foreach ([$overdue, $today, $later, $done] as $task) {
            $task->syncAssignees([$busy->id]);
        }

        $this->artisan('tasks:daily-digest')->assertSuccessful();

        Notification::assertSentTo($busy, DailyDigest::class, fn (DailyDigest $digest): bool => $digest->overdue->modelKeys() === [$overdue->id]
            && $digest->dueToday->modelKeys() === [$today->id]);
        Notification::assertNotSentTo($free, DailyDigest::class);
    }
}
