<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Projects\Show;
use App\Livewire\Projects\TaskRow;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Support\Icons;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The List view keeps responses small: rows are child components redrawn only when they change,
 * one shared menu serves every row, and icons point at a sprite instead of repeating their paths.
 */
class ListPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_rows_signature_changes_only_when_what_the_row_shows_changes(): void
    {
        $task = Task::factory()->create();
        $signature = fn (): string => $task->fresh()->load(['assignees', 'sprint'])->loadCount(['subtasks', 'attachments', 'comments'])->rowSignature();
        $before = $signature();

        $task->update(['description' => 'تفاصيل لا تظهر في القائمة']);
        $this->assertSame($before, $signature());

        $task->update(['status' => TaskStatus::Review]);
        $afterStatus = $signature();
        $this->assertNotSame($before, $afterStatus);

        $task->syncAssignees([$task->project->owner_id]);
        $this->assertNotSame($afterStatus, $signature());
    }

    public function test_the_list_draws_each_row_as_its_own_component_with_one_shared_menu(): void
    {
        $project = Project::factory()->create(['default_view' => 'list']);
        $section = Section::factory()->for($project)->create();
        Task::factory()->count(3)->for($project)->create(['section_id' => $section->id]);

        $html = Livewire::actingAs($project->owner)->test(Show::class, ['project' => $project])->html();

        $this->assertSame(3, substr_count($html, 'wire:name="projects.task-row"'));
        $this->assertSame(1, substr_count($html, 'x-data="rowMenu"'));
        $this->assertStringNotContainsString('<path', $html);
    }

    public function test_people_who_cannot_edit_get_no_row_menu(): void
    {
        $project = Project::factory()->create(['default_view' => 'list']);
        $viewer = $this->userWithPermissions(['projects.view', 'tasks.view']);
        $project->members()->attach($viewer, ['role' => ProjectRole::Viewer->value]);

        Livewire::actingAs($viewer)->test(Show::class, ['project' => $project])
            ->assertDontSeeHtml('x-data="rowMenu"');
    }

    public function test_a_row_cannot_be_reloaded_by_someone_who_lost_access(): void
    {
        $project = Project::factory()->private()->create();
        $task = Task::factory()->for($project)->create(['title' => 'مهمة سرية']);
        $member = $this->userWithPermissions(['projects.view', 'tasks.view']);
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        $row = Livewire::actingAs($member)->test(TaskRow::class, ['task' => $task])->assertSee('مهمة سرية');

        $project->members()->detach($member);

        $row->call('$refresh')->assertForbidden();
    }

    public function test_icons_point_at_the_sprite(): void
    {
        $this->assertSame('<svg class="ic size-4 text-fg-muted" aria-hidden="true"><use href="#i-flag"/></svg>', (string) Icons::svg('flag', 'size-4 text-fg-muted'));
        $this->assertStringContainsString('ic-bold size-5', (string) Icons::svg('grip'));
        $this->assertStringContainsString('#i-flag', Blade::render("@icon('flag', 'size-3')"));
        $this->assertStringContainsString('<symbol id="i-flag"', view('partials.icon-sprite')->render());
    }
}
