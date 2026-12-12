<?php

namespace Tests\Feature;

use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Livewire\MyTasks;
use App\Livewire\Projects\Show as ProjectShow;
use App\Livewire\Sprints\Plan;
use App\Livewire\Sprints\Show;
use App\Models\Project;
use App\Models\Section;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Problems found in the second audit of sprints. Each test failed before its fix.
 */
class SprintAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private Project $project;

    private Sprint $sprint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 10:00');

        $this->planner = $this->userWithPermissions(['projects.view', 'tasks.view', 'tasks.create', 'tasks.update', 'sprints.view', 'sprints.create', 'sprints.update']);
        $this->project = Project::factory()->create(['owner_id' => $this->planner->id]);
        Section::factory()->for($this->project)->create();
        $this->sprint = Sprint::factory()->create(['name' => 'Sprint يناير', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31']);
    }

    public function test_closing_a_sprint_with_everything_done_does_not_create_an_empty_next_sprint(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'status' => TaskStatus::Done]);

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('openClose')
            ->call('close');

        $this->assertSame(1, Sprint::count());
        $this->assertSame(SprintStatus::Closed, $this->sprint->fresh()->status);
    }

    public function test_choosing_an_existing_sprint_without_picking_one_shows_an_error(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id]);

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('openClose')
            ->set('closeTarget', 'next')
            ->set('nextSprintId', '999')
            ->call('close')
            ->assertHasErrors('nextSprintId');

        $this->assertSame(SprintStatus::Active, $this->sprint->fresh()->status);
    }

    public function test_tasks_cannot_be_taken_out_of_a_sprint_that_closed_while_the_plan_page_was_open(): void
    {
        $task = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id]);
        $page = Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint]);

        $this->sprint->update(['status' => SprintStatus::Closed]);

        $page->call('removeFromSprint', $task->id)->assertStatus(422);
        $this->assertSame($this->sprint->id, $task->fresh()->sprint_id);
    }

    public function test_losing_the_sprint_permission_stops_planning_on_an_open_page(): void
    {
        $task = Task::factory()->for($this->project)->create();
        $page = Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint]);

        $this->planner->role->syncPermissions(['projects.view', 'tasks.update', 'sprints.view']);
        $this->actingAs($this->planner->fresh());

        $page->set('selected', [$task->id])->call('confirmAdd')->assertForbidden();
        $this->assertNull($task->fresh()->sprint_id);
    }

    public function test_the_selection_survives_switching_the_project_filter(): void
    {
        $other = Project::factory()->create(['owner_id' => $this->planner->id]);
        $first = Task::factory()->for($this->project)->create();
        $second = Task::factory()->for($other)->create();

        $page = Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->set('projectIds', [$this->project->id])
            ->set('selected', [$first->id])
            ->set('projectIds', [$other->id])
            ->set('selected', [$first->id, $second->id])
            ->call('confirmAdd');

        $this->assertSame(2, $this->sprint->tasks()->count());
        $page->assertSet('projectIds', [$other->id]);
    }

    public function test_switching_the_project_filter_keeps_earlier_picks(): void
    {
        $first = Task::factory()->for($this->project)->create();
        $other = Project::factory()->create(['owner_id' => $this->planner->id]);

        Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->set('selected', [$first->id])
            ->set('projectIds', [$other->id])
            ->assertSet('selected', [$first->id]);
    }

    public function test_quick_add_while_showing_the_current_sprint_puts_the_task_in_it(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        $section = $this->project->sections()->first();

        Livewire::actingAs($this->planner)->withQueryParams(['sprint' => '1'])->test(ProjectShow::class, ['project' => $this->project])
            ->set('quickAdd.section-'.$section->id, 'مهمة داخل الـ Sprint')
            ->call('addTask', 'section-'.$section->id);

        $task = Task::firstWhere('title', 'مهمة داخل الـ Sprint');
        $this->assertSame($this->sprint->id, $task->sprint_id);
        $this->assertSame('2027-01-31', $task->due_date->toDateString());
    }

    public function test_quick_add_under_the_sprint_filter_without_planning_rights_explains_why_the_task_is_hidden(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        $member = $this->userWithPermissions(['projects.view', 'tasks.create', 'tasks.update', 'sprints.view']);
        $this->project->members()->attach($member, ['role' => 'member']);
        $section = $this->project->sections()->first();

        Livewire::actingAs($member)->withQueryParams(['sprint' => '1'])->test(ProjectShow::class, ['project' => $this->project])
            ->set('quickAdd.section-'.$section->id, 'مهمة برا')
            ->call('addTask', 'section-'.$section->id)
            ->assertDispatched('toast');

        $this->assertNull(Task::firstWhere('title', 'مهمة برا')->sprint_id);
    }

    public function test_an_active_sprint_past_its_end_says_the_period_ended(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active, 'starts_on' => '2026-12-01', 'ends_on' => '2026-12-15']);

        $this->actingAs($this->planner)->get(route('sprints.show', $this->sprint))
            ->assertSee('انتهت الفترة')
            ->assertDontSee('باقي 0 يوم');
    }

    public function test_an_old_link_with_the_sprint_filter_shows_everything_once_no_sprint_is_active(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'مهمة عادية'])->syncAssignees([$this->planner->id]);

        Livewire::actingAs($this->planner)->withQueryParams(['sprint' => '1'])->test(ProjectShow::class, ['project' => $this->project])
            ->assertSee('مهمة عادية');

        Livewire::actingAs($this->planner)->withQueryParams(['sprint' => '1'])->test(MyTasks::class)
            ->assertSee('مهمة عادية');
    }

    public function test_the_sprint_created_when_closing_a_long_ended_one_starts_today(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active, 'starts_on' => '2026-11-22', 'ends_on' => '2026-12-09']);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id]);

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('openClose')
            ->set('newSprintName', 'Sprint ديسمبر')
            ->call('close');

        $next = Sprint::firstWhere('name', 'Sprint ديسمبر');
        $this->assertSame('2026-12-20', $next->starts_on->toDateString());
        $this->assertSame('2027-01-06', $next->ends_on->toDateString());
    }

    public function test_planning_an_ended_sprint_warns_that_dates_will_be_in_the_past(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active, 'starts_on' => '2026-11-22', 'ends_on' => '2026-12-09']);

        $this->actingAs($this->planner)->get(route('sprints.plan', $this->sprint))->assertSee('فترة هذا الـ Sprint انتهت');
        $this->actingAs($this->planner)->get(route('sprints.show', $this->sprint))->assertSee('فترة الـ Sprint خلصت');
    }
}
