<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Projects\Show;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Edge cases found while auditing the calendar view.
 */
class CalendarEdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-09 10:00');

        $this->project = Project::factory()->create();
        Section::factory()->for($this->project)->create();
        $this->member = $this->userWithPermissions(['projects.view', 'tasks.create', 'tasks.update']);
        $this->project->members()->attach($this->member, ['role' => ProjectRole::Member->value]);
    }

    /**
     * @param  array<string, string>  $query
     */
    private function calendar(array $query = []): Testable
    {
        return Livewire::actingAs($this->member)
            ->withQueryParams(['view' => 'calendar', ...$query])
            ->test(Show::class, ['project' => $this->project]);
    }

    public function test_a_month_that_needs_six_weeks_shows_42_days(): void
    {
        $days = $this->calendar(['date' => '2026-05-15'])->instance()->calendarDays;

        $this->assertCount(42, $days);
        $this->assertSame('2026-04-26', $days[0]->toDateString());
        $this->assertSame('2026-06-06', end($days)->toDateString());
    }

    public function test_a_february_that_starts_on_sunday_shows_exactly_four_weeks(): void
    {
        $days = $this->calendar(['date' => '2026-02-10'])->instance()->calendarDays;

        $this->assertCount(28, $days);
        $this->assertSame('2026-02-01', $days[0]->toDateString());
    }

    public function test_a_leap_february_includes_the_29th(): void
    {
        $days = collect($this->calendar(['date' => '2028-02-29'])->instance()->calendarDays)->map->toDateString();

        $this->assertContains('2028-02-29', $days);
    }

    public function test_a_week_across_the_new_year_names_both_years(): void
    {
        $this->calendar(['mode' => 'week', 'date' => '2026-12-31'])
            ->assertSee('27 ديسمبر 2026 – 2 يناير 2027');
    }

    public function test_navigation_crosses_years_both_ways(): void
    {
        $component = $this->calendar(['date' => '2026-01-31'])->call('shiftCalendar', -1);
        $this->assertSame('2025-12-01', $component->get('calendarDate'));

        $component = $this->calendar(['mode' => 'week', 'date' => '2026-12-30'])->call('shiftCalendar', 1);
        $this->assertSame('2027-01-06', $component->get('calendarDate'));
    }

    public function test_an_unknown_mode_from_the_browser_falls_back_to_month(): void
    {
        $this->calendar()
            ->set('calendarMode', 'year')
            ->assertSet('calendarMode', 'month');

        $this->calendar(['mode' => 'year'])->assertSet('calendarMode', 'month')->assertSee('ديسمبر 2026');
    }

    public function test_the_last_calendar_mode_is_remembered(): void
    {
        $this->calendar()->call('setCalendarMode', 'week');

        $this->calendar()->assertSet('calendarMode', 'week');
    }

    public function test_a_mode_in_the_link_wins_over_the_remembered_one(): void
    {
        $this->calendar()->call('setCalendarMode', 'week');

        $this->calendar(['mode' => 'month'])->assertSet('calendarMode', 'month');
    }

    public function test_a_task_from_another_project_cannot_be_moved(): void
    {
        $foreign = Task::factory()->create(['due_date' => null]);

        $this->calendar()->call('moveToDate', $foreign->id, 0, '2026-12-20')->assertNotFound();
        $this->assertNull($foreign->fresh()->due_date);
    }

    public function test_dropping_on_the_same_day_changes_nothing(): void
    {
        $task = Task::factory()->for($this->project)->create(['due_date' => '2026-12-15']);

        $this->calendar()->call('moveToDate', $task->id, 2, '2026-12-15');

        $this->assertSame(0, $task->activities()->count());
    }

    public function test_quick_add_on_an_impossible_date_is_rejected(): void
    {
        $this->calendar()
            ->set('quickAdd.date-2026-02-31', 'مهمة')
            ->call('addTask', 'date-2026-02-31')
            ->assertHasErrors('date');

        $this->assertSame(0, Task::count());
    }

    public function test_changing_the_date_in_the_drawer_refreshes_the_calendar(): void
    {
        $task = Task::factory()->for($this->project)->create(['title' => 'مهمة متنقلة', 'due_date' => '2027-01-15']);

        $calendar = $this->calendar();
        $this->assertNull($calendar->instance()->calendarTasks->get('2026-12-15'));

        Livewire::actingAs($this->member)->test(Drawer::class)->call('open', $task->id)->call('setDueDate', '2026-12-15');
        $calendar->dispatch('task-updated');

        $this->assertSame(['مهمة متنقلة'], $calendar->instance()->calendarTasks->get('2026-12-15')->pluck('title')->all());
    }

    public function test_done_tasks_sit_after_open_ones_and_high_priority_comes_first(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'منتهية', 'due_date' => '2026-12-15', 'status' => 'done']);
        Task::factory()->for($this->project)->create(['title' => 'عادية', 'due_date' => '2026-12-15', 'priority' => 'low']);
        Task::factory()->for($this->project)->create(['title' => 'عاجلة', 'due_date' => '2026-12-15', 'priority' => 'high']);

        $titles = $this->calendar()->instance()->calendarTasks->get('2026-12-15')->pluck('title')->all();

        $this->assertSame(['عاجلة', 'عادية', 'منتهية'], $titles);
    }

    public function test_the_undated_list_hides_done_tasks_and_follows_the_section_filter(): void
    {
        $other = Section::factory()->for($this->project)->create();
        Task::factory()->for($this->project)->create(['title' => 'منتهية بدون تاريخ', 'due_date' => null, 'status' => 'done']);
        Task::factory()->for($this->project)->create(['title' => 'في قسم ثاني', 'due_date' => null, 'section_id' => $other->id]);
        Task::factory()->for($this->project)->create(['title' => 'في القسم الأول', 'due_date' => null, 'section_id' => $this->project->sections()->first()->id]);

        $titles = $this->calendar(['section' => (string) $other->id])->instance()->undatedTasks->pluck('title')->all();

        $this->assertSame(['في قسم ثاني'], $titles);
    }

    public function test_a_far_away_year_in_the_link_does_not_crash(): void
    {
        $this->calendar(['date' => '0001-01-01'])->assertOk();
        $this->calendar(['date' => '9999-12-31', 'mode' => 'week'])->assertOk();
    }

    public function test_viewers_see_the_calendar_without_add_or_drag_controls(): void
    {
        $viewer = $this->userWithPermissions(['projects.view']);
        $this->project->members()->attach($viewer, ['role' => ProjectRole::Viewer->value]);
        Task::factory()->for($this->project)->create(['title' => 'مهمة للعرض', 'due_date' => '2026-12-10']);

        Livewire::actingAs($viewer)->withQueryParams(['view' => 'calendar', 'mode' => 'week'])->test(Show::class, ['project' => $this->project])
            ->assertSee('مهمة للعرض')
            ->assertDontSeeHtml('wire:sort="moveToDate"')
            ->assertDontSeeHtml('placeholder="+ إضافة"');
    }
}
