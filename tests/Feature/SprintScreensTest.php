<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Livewire\MyTasks;
use App\Livewire\Projects\Show as ProjectShow;
use App\Livewire\Sprints\Index;
use App\Livewire\Sprints\Plan;
use App\Livewire\Sprints\Show;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Role;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SprintScreensTest extends TestCase
{
    use RefreshDatabase;

    private User $planner;

    private Project $project;

    private Sprint $sprint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-20 10:00');

        $this->planner = $this->userWithPermissions(['projects.view', 'tasks.view', 'tasks.update', 'sprints.view', 'sprints.create', 'sprints.update', 'sprints.delete']);
        $this->project = Project::factory()->create(['name' => 'RMS', 'owner_id' => $this->planner->id]);
        $this->sprint = Sprint::factory()->create(['name' => 'Sprint يناير', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-31']);
    }

    public function test_sprint_pages_need_their_permissions(): void
    {
        $this->actingAs($this->userWithPermissions(['projects.view']))->get(route('sprints.index'))->assertForbidden();

        $viewer = $this->userWithPermissions(['projects.view', 'sprints.view']);
        $this->actingAs($viewer)->get(route('sprints.index'))->assertOk()->assertSee('Sprint يناير');
        $this->actingAs($viewer)->get(route('sprints.show', $this->sprint))->assertOk();
        $this->actingAs($viewer)->get(route('sprints.plan', $this->sprint))->assertForbidden();
    }

    public function test_creating_a_sprint_checks_dates_and_opens_planning(): void
    {
        Livewire::actingAs($this->planner)->test(Index::class)
            ->call('openCreate')
            ->set('name', 'Sprint فبراير')
            ->set('startsOn', '2027-02-10')
            ->set('endsOn', '2027-02-01')
            ->call('create')
            ->assertHasErrors('endsOn')
            ->assertSee('تاريخ النهاية لازم يكون بعد تاريخ البداية');

        Livewire::actingAs($this->planner)->test(Index::class)
            ->call('openCreate')
            ->set('name', 'Sprint فبراير')
            ->set('startsOn', '2027-02-01')
            ->set('endsOn', '2027-02-28')
            ->call('create')
            ->assertRedirect(route('sprints.plan', Sprint::firstWhere('name', 'Sprint فبراير')));
    }

    public function test_a_new_sprint_suggests_dates_right_after_the_latest_one(): void
    {
        Livewire::actingAs($this->planner)->test(Index::class)
            ->call('openCreate')
            ->assertSet('startsOn', '2027-02-01')
            ->assertSet('endsOn', '2027-03-03');
    }

    public function test_planning_a_closed_sprint_is_not_possible(): void
    {
        $this->sprint->update(['status' => SprintStatus::Closed]);

        $this->actingAs($this->planner)->get(route('sprints.plan', $this->sprint))->assertNotFound();
    }

    public function test_the_planner_sees_tasks_grouped_by_project_and_can_filter_one_project(): void
    {
        $other = Project::factory()->create(['name' => 'تكامل', 'owner_id' => $this->planner->id]);
        Task::factory()->for($this->project)->create(['title' => 'مهمة RMS']);
        Task::factory()->for($other)->create(['title' => 'مهمة تكامل']);
        Task::factory()->for(Project::factory()->private())->create(['title' => 'مهمة سرية']);

        Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->assertSee('مهمة RMS')
            ->assertSee('مهمة تكامل')
            ->assertDontSee('مهمة سرية');

        Livewire::actingAs($this->planner)->withQueryParams(['projects' => [$other->id]])->test(Plan::class, ['sprint' => $this->sprint])
            ->assertSee('مهمة تكامل')
            ->assertDontSee('مهمة RMS');
    }

    public function test_adding_selected_tasks_shows_the_date_changes_first(): void
    {
        $inside = Task::factory()->for($this->project)->create(['due_date' => '2027-01-10']);
        $old = Task::factory()->for($this->project)->create(['due_date' => '2026-12-03']);

        $page = Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->set('selected', [$inside->id, $old->id])
            ->call('reviewSelected')
            ->assertSet('showPreview', true);

        $this->assertSame(1, $page->instance()->preview->where('changes', true)->count());

        $page->call('confirmAdd')->assertSet('selected', [])->assertDispatched('toast');

        $this->assertSame($this->sprint->id, $inside->fresh()->sprint_id);
        $this->assertSame('2027-01-31', $old->fresh()->due_date->toDateString());
    }

    public function test_the_plus_button_adds_at_once_when_the_date_stays_and_asks_when_it_changes(): void
    {
        $inside = Task::factory()->for($this->project)->create(['due_date' => '2027-01-10']);
        $undated = Task::factory()->for($this->project)->create(['due_date' => null]);

        Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->call('addOne', $inside->id)
            ->assertSet('showPreview', false)
            ->call('addOne', $undated->id)
            ->assertSet('showPreview', true);

        $this->assertSame($this->sprint->id, $inside->fresh()->sprint_id);
        $this->assertNull($undated->fresh()->sprint_id);
    }

    public function test_task_ids_slipped_into_the_selection_from_a_private_project_are_ignored(): void
    {
        $secret = Task::factory()->for(Project::factory()->private())->create();
        $mine = Task::factory()->for($this->project)->create(['due_date' => '2027-01-10']);

        Livewire::actingAs($this->planner)->test(Plan::class, ['sprint' => $this->sprint])
            ->set('selected', [$secret->id, $mine->id])
            ->call('confirmAdd');

        $this->assertNull($secret->fresh()->sprint_id);
        $this->assertSame($this->sprint->id, $mine->fresh()->sprint_id);
    }

    public function test_the_sprint_page_hides_private_tasks_but_counts_them(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'مهمة ظاهرة', 'sprint_id' => $this->sprint->id]);
        Task::factory()->for(Project::factory()->private())->create(['title' => 'مهمة مخفية', 'sprint_id' => $this->sprint->id]);

        $this->actingAs($this->planner)->get(route('sprints.show', $this->sprint))
            ->assertOk()
            ->assertSee('مهمة ظاهرة')
            ->assertDontSee('مهمة مخفية')
            ->assertSee('فيه 1 مهام في مشاريع خاصة')
            ->assertSee('0 من 2 مهام منتهية');
    }

    public function test_the_people_tab_groups_by_the_responsible_person(): void
    {
        $faisal = User::factory()->create(['name' => 'فيصل']);
        $this->project->members()->attach($faisal, ['role' => ProjectRole::Member->value]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id])->syncAssignees([$faisal->id]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'status' => TaskStatus::Done])->syncAssignees([$faisal->id]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id]);

        $people = Livewire::actingAs($this->planner)->withQueryParams(['tab' => 'people'])->test(Show::class, ['sprint' => $this->sprint])
            ->assertSee('بدون مكلف')
            ->instance()->people;

        $this->assertSame('فيصل', $people[0]['user']->name);
        $this->assertSame(1, $people[0]['done']);
        $this->assertCount(2, $people[0]['tasks']);
        $this->assertNull($people[1]['user']);
    }

    public function test_board_drag_follows_the_review_rule_and_project_rights(): void
    {
        $this->project->update(['review_required' => true]);
        $member = $this->userWithPermissions(['projects.view', 'tasks.update', 'sprints.view']);
        $this->project->members()->attach($member, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'status' => TaskStatus::InProgress]);

        Livewire::actingAs($member)->test(Show::class, ['sprint' => $this->sprint])
            ->call('moveToStatus', $task->id, 0, 'done')
            ->assertDispatched('toast');
        $this->assertSame(TaskStatus::Review, $task->fresh()->status);

        $outsider = $this->userWithPermissions(['projects.view', 'tasks.update', 'sprints.view']);
        Livewire::actingAs($outsider)->test(Show::class, ['sprint' => $this->sprint])
            ->call('moveToStatus', $task->id, 0, 'new')
            ->assertForbidden();
    }

    public function test_starting_reloads_the_page_so_the_sidebar_shows_the_active_sprint(): void
    {
        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('start')
            ->assertRedirect(route('sprints.show', $this->sprint));

        $this->assertSame(SprintStatus::Active, $this->sprint->fresh()->status);
        $this->actingAs($this->planner)->get(route('sprints.show', $this->sprint))->assertSeeInOrder(['Sprint يناير', '·', '0/0'])->assertSee('بدأ Sprint يناير');
    }

    public function test_starting_a_second_sprint_is_refused_while_one_is_active(): void
    {
        Sprint::factory()->active()->create();

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('start')
            ->assertDispatched('toast');

        $this->assertSame(SprintStatus::Planned, $this->sprint->fresh()->status);
    }

    public function test_closing_into_a_new_sprint_creates_it_with_the_same_length_and_moves_unfinished_tasks(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        $open = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'due_date' => '2027-01-20']);

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])
            ->call('openClose')
            ->assertSet('closeTarget', 'new')
            ->set('newSprintName', 'Sprint فبراير')
            ->call('close');

        $next = Sprint::firstWhere('name', 'Sprint فبراير');
        $this->assertSame('2027-02-01', $next->starts_on->toDateString());
        $this->assertSame('2027-03-03', $next->ends_on->toDateString());
        $this->assertSame($next->id, $open->fresh()->sprint_id);
        $this->assertSame('2027-03-03', $open->fresh()->due_date->toDateString());
        $this->assertSame(SprintStatus::Closed, $this->sprint->fresh()->status);
    }

    public function test_viewers_of_sprints_cannot_manage_them(): void
    {
        $viewer = $this->userWithPermissions(['projects.view', 'sprints.view']);

        Livewire::actingAs($viewer)->test(Show::class, ['sprint' => $this->sprint])->call('start')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['sprint' => $this->sprint])->call('openClose')->assertForbidden();
        Livewire::actingAs($viewer)->test(Show::class, ['sprint' => $this->sprint])->call('delete')->assertForbidden();
    }

    public function test_deleting_a_sprint_keeps_its_tasks_and_their_dates(): void
    {
        $task = Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'due_date' => '2027-01-15']);

        Livewire::actingAs($this->planner)->test(Show::class, ['sprint' => $this->sprint])->call('delete');

        $this->assertModelMissing($this->sprint);
        $this->assertNull($task->fresh()->sprint_id);
        $this->assertSame('2027-01-15', $task->fresh()->due_date->toDateString());
    }

    public function test_the_project_page_can_show_only_the_active_sprint(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        Task::factory()->for($this->project)->create(['title' => 'داخل الـ Sprint', 'sprint_id' => $this->sprint->id]);
        Task::factory()->for($this->project)->create(['title' => 'برا الـ Sprint']);

        Livewire::actingAs($this->planner)->withQueryParams(['sprint' => '1'])->test(ProjectShow::class, ['project' => $this->project])
            ->assertSee('داخل الـ Sprint')
            ->assertDontSee('برا الـ Sprint');

        $this->actingAs($this->planner)->get(route('projects.show', $this->project))
            ->assertSee('Sprint الحالي')
            ->assertSee('تخطيط Sprint يناير');
    }

    public function test_the_drawer_puts_a_task_in_a_sprint_and_explains_a_date_change(): void
    {
        $task = Task::factory()->for($this->project)->create(['due_date' => '2026-12-01']);

        Livewire::actingAs($this->planner)->test(Drawer::class)
            ->call('open', $task->id)
            ->call('setSprint', (string) $this->sprint->id)
            ->assertDispatched('toast');

        $this->assertSame($this->sprint->id, $task->fresh()->sprint_id);
        $this->assertSame('2027-01-31', $task->fresh()->due_date->toDateString());

        Livewire::actingAs($this->planner)->test(Drawer::class)->call('open', $task->id)->call('setSprint', '');
        $this->assertNull($task->fresh()->sprint_id);
    }

    public function test_the_drawer_sprint_field_needs_the_sprint_permission(): void
    {
        $member = $this->userWithPermissions(['projects.view', 'tasks.update', 'sprints.view']);
        $this->project->members()->attach($member, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($this->project)->create();

        Livewire::actingAs($member)->test(Drawer::class)
            ->call('open', $task->id)
            ->call('setSprint', (string) $this->sprint->id)
            ->assertForbidden();
    }

    public function test_my_tasks_can_show_only_the_active_sprint(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        Task::factory()->for($this->project)->create(['title' => 'في الـ Sprint', 'sprint_id' => $this->sprint->id])->syncAssignees([$this->planner->id]);
        Task::factory()->for($this->project)->create(['title' => 'برا الـ Sprint'])->syncAssignees([$this->planner->id]);

        Livewire::actingAs($this->planner)->withQueryParams(['sprint' => '1'])->test(MyTasks::class)
            ->assertSee('في الـ Sprint')
            ->assertDontSee('برا الـ Sprint');
    }

    public function test_the_sidebar_shows_the_active_sprint_progress(): void
    {
        $this->sprint->update(['status' => SprintStatus::Active]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id, 'status' => TaskStatus::Done]);
        Task::factory()->for($this->project)->create(['sprint_id' => $this->sprint->id]);

        $this->actingAs($this->planner)->get(route('my-tasks'))->assertSeeInOrder(['Sprint يناير', '·', '1/2']);
    }

    public function test_the_roles_screen_has_a_sprints_row(): void
    {
        $this->actingAs($this->superAdmin())->get(route('admin.roles'))->assertSee('الـ Sprints');
    }

    public function test_existing_roles_get_sprint_permissions_from_the_migration(): void
    {
        $manager = Role::factory()->create();
        $manager->syncPermissions(['projects.view', 'projects.update']);
        $employee = Role::factory()->create();
        $employee->syncPermissions(['projects.view']);
        $nobody = Role::factory()->create();

        $migration = require database_path('migrations/2026_12_12_184320_grant_sprint_permissions_to_existing_roles.php');
        $migration->up();

        $this->assertEqualsCanonicalizing(['sprints.view', 'sprints.create', 'sprints.update', 'sprints.delete'], $manager->fresh()->permissions->map->key()->filter(fn ($key) => str_starts_with($key, 'sprints'))->values()->all());
        $this->assertSame(['sprints.view'], $employee->fresh()->permissions->map->key()->filter(fn ($key) => str_starts_with($key, 'sprints'))->values()->all());
        $this->assertCount(0, $nobody->fresh()->permissions);
    }
}
