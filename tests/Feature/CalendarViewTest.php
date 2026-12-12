<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Projects\Show;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class CalendarViewTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-09 10:00');

        $this->project = Project::factory()->create();
        Section::factory()->for($this->project)->create(['name' => 'تطوير']);
        $this->member = $this->userWithPermissions(['projects.view', 'tasks.create', 'tasks.update']);
        $this->project->members()->attach($this->member, ['role' => ProjectRole::Member->value]);
    }

    private function calendar(array $query = []): Testable
    {
        return Livewire::actingAs($this->member)
            ->withQueryParams(['view' => 'calendar', ...$query])
            ->test(Show::class, ['project' => $this->project]);
    }

    public function test_the_month_view_covers_whole_weeks_from_sunday(): void
    {
        $component = $this->calendar();
        $days = $component->instance()->calendarDays;

        $this->assertSame('2026-11-29', $days[0]->toDateString());
        $this->assertSame('2027-01-02', end($days)->toDateString());
        $this->assertCount(35, $days);
        $component->assertSee('ديسمبر 2026');
    }

    public function test_the_week_view_shows_sunday_to_saturday(): void
    {
        $component = $this->calendar(['mode' => 'week']);
        $days = $component->instance()->calendarDays;

        $this->assertCount(7, $days);
        $this->assertSame('2026-12-06', $days[0]->toDateString());
        $this->assertSame('2026-12-12', $days[6]->toDateString());
        $component->assertSee('6 – 12 ديسمبر 2026');
    }

    public function test_tasks_show_on_their_due_date_and_undated_ones_on_the_side(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'تسليم الواجهة', 'due_date' => '2026-12-15']);
        Task::factory()->for($this->project)->create(['title' => 'مهمة الشهر الجاي', 'due_date' => '2027-01-20']);
        Task::factory()->for($this->project)->create(['title' => 'بدون موعد', 'due_date' => null]);

        $component = $this->calendar();

        $this->assertSame(['تسليم الواجهة'], $component->instance()->calendarTasks->get('2026-12-15')->pluck('title')->all());
        $component->assertSee('تسليم الواجهة')
            ->assertDontSee('مهمة الشهر الجاي')
            ->assertSee('بدون موعد');
    }

    public function test_navigation_moves_by_month_or_week_and_today_resets(): void
    {
        $component = $this->calendar()->call('shiftCalendar', 1);
        $this->assertSame('2027-01-01', $component->get('calendarDate'));

        $component->call('setCalendarMode', 'week')->call('calendarToday')->call('shiftCalendar', -1);
        $this->assertSame('2026-12-02', $component->get('calendarDate'));

        $component->call('calendarToday');
        $this->assertSame('', $component->get('calendarDate'));
    }

    public function test_more_than_three_tasks_in_a_day_links_to_that_week(): void
    {
        Task::factory()->for($this->project)->count(5)->create(['due_date' => '2026-12-17']);

        $this->calendar()
            ->assertSee('+2 أخرى')
            ->call('showWeekOf', '2026-12-17')
            ->assertSet('calendarMode', 'week')
            ->assertSet('calendarDate', '2026-12-17');
    }

    public function test_dropping_a_task_on_a_day_sets_its_date_and_on_no_date_clears_it(): void
    {
        $task = Task::factory()->for($this->project)->create(['due_date' => null]);

        $this->calendar()->call('moveToDate', $task->id, 0, '2026-12-20');
        $this->assertSame('2026-12-20', $task->fresh()->due_date->toDateString());

        $this->calendar()->call('moveToDate', $task->id, 0, 'none');
        $this->assertNull($task->fresh()->due_date);
        $this->assertSame(2, $task->activities()->count());
    }

    public function test_a_bad_date_from_the_browser_is_rejected(): void
    {
        $task = Task::factory()->for($this->project)->create();

        $this->calendar()->call('moveToDate', $task->id, 0, 'tomorrow')->assertHasErrors('date');
    }

    public function test_viewers_cannot_move_tasks_on_the_calendar(): void
    {
        $viewer = $this->userWithPermissions(['projects.view', 'tasks.update']);
        $this->project->members()->attach($viewer, ['role' => ProjectRole::Viewer->value]);
        $task = Task::factory()->for($this->project)->create();

        Livewire::actingAs($viewer)->withQueryParams(['view' => 'calendar'])->test(Show::class, ['project' => $this->project])
            ->call('moveToDate', $task->id, 0, '2026-12-20')
            ->assertForbidden();
    }

    public function test_quick_add_on_a_day_creates_a_task_due_that_day(): void
    {
        $this->calendar()
            ->set('quickAdd.date-2026-12-22', 'اجتماع مع العميل')
            ->call('addTask', 'date-2026-12-22');

        $task = Task::firstWhere('title', 'اجتماع مع العميل');
        $this->assertSame('2026-12-22', $task->due_date->toDateString());
        $this->assertSame(TaskStatus::New, $task->status);
    }

    public function test_filters_apply_to_the_calendar(): void
    {
        $mine = Task::factory()->for($this->project)->create(['title' => 'مهمتي', 'due_date' => '2026-12-10']);
        $mine->syncAssignees([$this->member->id]);
        Task::factory()->for($this->project)->create(['title' => 'مهمة غيري', 'due_date' => '2026-12-10']);

        $this->calendar(['assignee' => 'me'])->assertSee('مهمتي')->assertDontSee('مهمة غيري');
    }

    public function test_the_calendar_choice_is_remembered_per_member(): void
    {
        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])->set('view', 'calendar');

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])->assertSet('view', 'calendar');
    }

    public function test_an_impossible_date_in_the_link_falls_back_to_today(): void
    {
        $this->calendar(['date' => '2026-02-31'])->assertSee('ديسمبر 2026');
    }
}
