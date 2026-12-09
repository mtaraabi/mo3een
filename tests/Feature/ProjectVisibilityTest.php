<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_private_project_is_hidden_from_non_members_even_super_admins(): void
    {
        $project = Project::factory()->private()->create();
        $admin = $this->superAdmin();

        $this->actingAs($admin)->get(route('projects.show', $project))->assertForbidden();
        $this->assertFalse(Project::visibleTo($admin)->whereKey($project->id)->exists());
    }

    public function test_a_member_can_open_a_private_project(): void
    {
        $project = Project::factory()->private()->create();
        $member = $this->userWithPermissions();
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        $this->actingAs($member)->get(route('projects.show', $project))->assertOk()->assertSee($project->name);
    }

    public function test_a_public_project_needs_the_projects_view_permission_for_non_members(): void
    {
        $project = Project::factory()->create();

        $this->actingAs($this->userWithPermissions(['projects.view']))
            ->get(route('projects.show', $project))
            ->assertOk();

        $this->actingAs($this->userWithPermissions([]))
            ->get(route('projects.show', $project))
            ->assertForbidden();
    }

    public function test_the_projects_list_shows_only_visible_projects(): void
    {
        $user = $this->userWithPermissions(['projects.view']);
        Project::factory()->create(['name' => 'مشروع عام']);
        Project::factory()->private()->create(['name' => 'مشروع سري']);

        $this->actingAs($user)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('مشروع عام')
            ->assertDontSee('مشروع سري');
    }
}
