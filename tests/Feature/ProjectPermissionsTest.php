<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Projects\Index;
use App\Livewire\Projects\Settings;
use App\Livewire\Projects\Show;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectPermissionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_a_project_requires_the_create_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['projects.view']));

        Livewire::test(Index::class)
            ->set('name', 'مشروع جديد')
            ->call('create')
            ->assertForbidden();
    }

    public function test_creating_a_project_makes_the_creator_owner_and_applies_the_template(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'projects.create']);
        $this->actingAs($user);

        Livewire::test(Index::class)
            ->set('name', 'RMS 4')
            ->set('visibility', 'private')
            ->set('template', 'phases')
            ->call('create')
            ->assertHasNoErrors();

        $project = Project::firstWhere('name', 'RMS 4');
        $this->assertSame(ProjectRole::Owner, $project->roleFor($user));
        $this->assertSame(['تخطيط', 'تصميم', 'تطوير', 'اختبار', 'صيانة'], $project->sections()->pluck('name')->all());
    }

    public function test_a_viewer_cannot_add_tasks(): void
    {
        $project = Project::factory()->create();
        Section::factory()->for($project)->create();
        $viewer = $this->userWithPermissions(['projects.view', 'tasks.create', 'tasks.update']);
        $project->members()->attach($viewer, ['role' => ProjectRole::Viewer->value]);

        Livewire::actingAs($viewer)->test(Show::class, ['project' => $project])
            ->set('quickAdd.section-'.$project->sections()->first()->id, 'مهمة')
            ->call('addTask', 'section-'.$project->sections()->first()->id)
            ->assertForbidden();
    }

    public function test_a_member_without_the_tasks_create_permission_cannot_add_tasks(): void
    {
        $project = Project::factory()->create();
        $section = Section::factory()->for($project)->create();
        $member = $this->userWithPermissions(['projects.view', 'tasks.update']);
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        Livewire::actingAs($member)->test(Show::class, ['project' => $project])
            ->set('quickAdd.section-'.$section->id, 'مهمة')
            ->call('addTask', 'section-'.$section->id)
            ->assertForbidden();
    }

    public function test_a_member_without_the_delete_permission_cannot_delete_tasks(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create();
        $member = $this->userWithPermissions(['projects.view', 'tasks.create', 'tasks.update']);
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        Livewire::actingAs($member)->test(Drawer::class)
            ->call('open', $task->id)
            ->call('deleteTask')
            ->assertForbidden();

        $this->assertModelExists($task);
    }

    public function test_project_settings_are_for_owners_and_managers_of_public_projects(): void
    {
        $project = Project::factory()->create();
        $member = $this->userWithPermissions(['projects.view']);
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        $this->actingAs($member)->get(route('projects.settings', $project))->assertForbidden();
        $this->actingAs($this->userWithPermissions(['projects.view', 'projects.update']))->get(route('projects.settings', $project))->assertOk();
        $this->actingAs($project->owner)->get(route('projects.settings', $project))->assertOk();
    }

    public function test_the_last_owner_cannot_be_removed(): void
    {
        $project = Project::factory()->create();

        Livewire::actingAs($project->owner)->test(Settings::class, ['project' => $project])
            ->call('removeMember', $project->owner_id);

        $this->assertSame(ProjectRole::Owner, $project->roleFor($project->owner));
    }
}
