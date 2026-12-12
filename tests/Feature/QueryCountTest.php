<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Guards against N+1 queries: page query counts must not grow with the number of tasks.
 */
class QueryCountTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{0: Project, 1: User}
     */
    private function projectWithTasks(int $count): array
    {
        $project = Project::factory()->create();
        $members = User::factory()->count(3)->create();
        $project->members()->attach($members->mapWithKeys(fn (User $user): array => [$user->id => ['role' => ProjectRole::Member->value]]));
        $sections = Section::factory()->for($project)->count(3)->sequence(fn ($sequence): array => ['position' => $sequence->index])->create();

        Task::factory()->for($project)->count($count)->sequence(fn ($sequence): array => [
            'section_id' => $sections[$sequence->index % 3]->id,
            'due_date' => today()->addDays($sequence->index % 10 - 3),
        ])->create()->each(fn (Task $task) => $task->syncAssignees($members->random(2)->pluck('id')->all()));

        Task::query()->each(fn (Task $task) => $task->assignees()->syncWithoutDetaching([$project->owner_id]));

        return [$project, $project->owner];
    }

    private function countQueries(callable $callback): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $callback();
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    }

    public function test_the_project_and_my_tasks_pages_do_not_grow_queries_per_task(): void
    {
        [$small, $smallOwner] = $this->projectWithTasks(3);
        [$large, $largeOwner] = $this->projectWithTasks(30);

        foreach (['list', 'board', 'calendar'] as $view) {
            $smallCount = $this->countQueries(fn () => $this->actingAs($smallOwner)->get(route('projects.show', ['project' => $small, 'view' => $view]))->assertOk());
            $largeCount = $this->countQueries(fn () => $this->actingAs($largeOwner)->get(route('projects.show', ['project' => $large, 'view' => $view]))->assertOk());

            $this->assertSame($smallCount, $largeCount, "{$view} view: {$smallCount} queries with 3 tasks, {$largeCount} with 30");
        }

        $smallCount = $this->countQueries(fn () => $this->actingAs($smallOwner)->get(route('my-tasks'))->assertOk());
        $largeCount = $this->countQueries(fn () => $this->actingAs($largeOwner)->get(route('my-tasks'))->assertOk());

        $this->assertSame($smallCount, $largeCount, "my tasks: {$smallCount} queries with 3 tasks, {$largeCount} with 30");
    }
}
