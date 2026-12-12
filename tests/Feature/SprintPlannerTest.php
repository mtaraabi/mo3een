<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use App\Support\SprintPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class SprintPlannerTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $planner;

    private Sprint $sprint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 10:00');

        $this->planner = $this->userWithPermissions(['projects.view', 'tasks.update', 'sprints.view', 'sprints.update']);
        $this->project = Project::factory()->create(['owner_id' => $this->planner->id]);
        $this->sprint = Sprint::factory()->create(['name' => 'Sprint يناير', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31']);
    }

    public function test_the_date_rule_keeps_dates_inside_and_moves_the_rest_to_the_last_day(): void
    {
        $inside = Task::factory()->for($this->project)->create(['due_date' => '2027-01-10']);
        $old = Task::factory()->for($this->project)->create(['due_date' => '2026-12-03']);
        $later = Task::factory()->for($this->project)->create(['due_date' => '2027-03-01']);
        $undated = Task::factory()->for($this->project)->create(['due_date' => null]);

        (new SprintPlanner($this->planner))->add($this->sprint, collect([$inside, $old, $later, $undated]));

        $this->assertSame('2027-01-10', $inside->fresh()->due_date->toDateString());
        $this->assertSame('2027-01-31', $old->fresh()->due_date->toDateString());
        $this->assertSame('2027-01-31', $later->fresh()->due_date->toDateString());
        $this->assertSame('2027-01-31', $undated->fresh()->due_date->toDateString());
        $this->assertSame(4, $this->sprint->tasks()->count());
    }

    public function test_the_old_date_is_kept_in_the_activity_log(): void
    {
        $task = Task::factory()->for($this->project)->create(['due_date' => '2026-12-03']);

        (new SprintPlanner($this->planner))->add($this->sprint, collect([$task]));

        $this->assertSame('أضاف المهمة إلى Sprint يناير، وتغير التاريخ من 3 ديسمبر إلى 31 يناير', $task->activities()->value('description'));
    }

    public function test_the_preview_tells_which_dates_will_change(): void
    {
        $inside = Task::factory()->for($this->project)->create(['due_date' => '2027-01-10']);
        $old = Task::factory()->for($this->project)->create(['due_date' => '2026-12-03']);

        $preview = SprintPlanner::preview($this->sprint, collect([$inside, $old]));

        $this->assertFalse($preview[0]['changes']);
        $this->assertTrue($preview[1]['changes']);
        $this->assertSame('2026-12-03', $preview[1]['from']);
        $this->assertSame('2027-01-31', $preview[1]['to']);
    }

    public function test_candidates_skip_finished_tasks_and_tasks_in_other_open_sprints(): void
    {
        $free = Task::factory()->for($this->project)->create();
        Task::factory()->for($this->project)->create(['status' => TaskStatus::Done]);
        Task::factory()->for($this->project)->create(['sprint_id' => Sprint::factory()->active()->create()->id]);
        $fromClosed = Task::factory()->for($this->project)->create(['sprint_id' => Sprint::factory()->closed()->create()->id]);

        $ids = (new SprintPlanner($this->planner))->candidatesQuery($this->sprint)->pluck('id')->sort()->values()->all();

        $this->assertSame([$free->id, $fromClosed->id], $ids);
    }

    public function test_candidates_only_come_from_projects_where_the_planner_may_change_tasks(): void
    {
        $private = Project::factory()->private()->create();
        Task::factory()->for($private)->create();
        $viewOnly = Project::factory()->create();
        $viewOnly->members()->attach($this->planner, ['role' => ProjectRole::Viewer->value]);
        Task::factory()->for($viewOnly)->create();
        $mine = Task::factory()->for($this->project)->create();

        $ids = (new SprintPlanner($this->planner))->candidatesQuery($this->sprint)->pluck('id')->all();

        $this->assertSame([$mine->id], $ids);
    }

    public function test_adding_a_task_from_a_project_the_planner_cannot_change_is_refused(): void
    {
        $task = Task::factory()->for(Project::factory()->private())->create();

        $this->expectException(HttpException::class);

        (new SprintPlanner($this->planner))->add($this->sprint, collect([$task]));
    }

    public function test_only_one_sprint_can_be_active(): void
    {
        $planner = new SprintPlanner($this->planner);
        $second = Sprint::factory()->create();

        $this->assertTrue($planner->start($this->sprint));
        $this->assertFalse($planner->start($second));
        $this->assertSame(SprintStatus::Planned, $second->fresh()->status);
    }

    public function test_closing_moves_unfinished_tasks_to_the_next_sprint_with_its_date_rule(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        $next = Sprint::factory()->create(['name' => 'Sprint فبراير', 'starts_on' => '2027-02-01', 'ends_on' => '2027-02-28']);
        $done = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'status' => TaskStatus::Done, 'due_date' => '2027-01-05']);
        $open = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'due_date' => '2027-01-20']);

        $summary = (new SprintPlanner($this->planner))->close($this->sprint, $next);

        $this->assertSame($this->sprint->id, $done->fresh()->sprint_id);
        $this->assertSame($next->id, $open->fresh()->sprint_id);
        $this->assertSame('2027-02-28', $open->fresh()->due_date->toDateString());
        $this->assertSame(['total' => 2, 'done' => 1, 'carried' => 1, 'removed' => 0, 'next_sprint' => 'Sprint فبراير'], $summary);
        $this->assertSame(SprintStatus::Closed, $this->sprint->fresh()->status);
        $this->assertSame($summary, $this->sprint->fresh()->summary);
        $this->assertStringContainsString('انتقلت المهمة من Sprint يناير إلى Sprint فبراير', $open->activities()->value('description'));
    }

    public function test_closing_without_a_next_sprint_releases_unfinished_tasks_and_keeps_their_dates(): void
    {
        $open = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'due_date' => '2027-01-20']);

        $summary = (new SprintPlanner($this->planner))->close($this->sprint);

        $this->assertNull($open->fresh()->sprint_id);
        $this->assertSame('2027-01-20', $open->fresh()->due_date->toDateString());
        $this->assertSame(1, $summary['removed']);
    }

    public function test_a_closed_sprint_takes_no_tasks_and_cannot_close_again(): void
    {
        $this->sprint->update(['status' => SprintStatus::Closed]);
        $task = Task::factory()->for($this->project)->create();

        $this->expectException(HttpException::class);

        (new SprintPlanner($this->planner))->add($this->sprint, collect([$task]));
    }

    public function test_removing_a_task_keeps_its_date_and_logs_it(): void
    {
        $task = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'due_date' => '2027-01-15']);

        (new SprintPlanner($this->planner))->remove($task);

        $this->assertNull($task->fresh()->sprint_id);
        $this->assertSame('2027-01-15', $task->fresh()->due_date->toDateString());
        $this->assertSame('شال المهمة من Sprint يناير', $task->activities()->value('description'));
    }
}
