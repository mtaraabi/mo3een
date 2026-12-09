<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Users;
use App\Livewire\Projects\Show;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Role;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Findings from the security audit. Each test reproduces a hole that was open before the fix.
 */
class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    public function test_setting_the_drawer_task_id_from_the_browser_cannot_reveal_a_private_task(): void
    {
        $task = Task::factory()->for(Project::factory()->private())->create(['title' => 'خطة سرية']);

        $this->expectException(CannotUpdateLockedPropertyException::class);

        Livewire::actingAs($this->superAdmin())->test(Drawer::class)
            ->set('taskId', $task->id);
    }

    public function test_a_shared_link_to_a_private_task_shows_nothing_to_outsiders(): void
    {
        $task = Task::factory()->for(Project::factory()->private())->create(['title' => 'خطة سرية']);

        Livewire::actingAs($this->superAdmin())->withQueryParams(['task' => $task->id])->test(Drawer::class)
            ->assertSet('taskId', null)
            ->assertDontSee('خطة سرية');
    }

    public function test_a_user_manager_cannot_give_anyone_the_super_role(): void
    {
        $superRole = Role::factory()->super()->create();
        $manager = $this->userWithPermissions(['users.view', 'users.update']);

        Livewire::actingAs($manager)->test(Users::class)
            ->call('edit', $manager->id)
            ->set('roleId', (string) $superRole->id)
            ->call('save')
            ->assertHasErrors('roleId');

        $this->assertNotSame($superRole->id, $manager->fresh()->role_id);
    }

    public function test_a_user_manager_cannot_edit_a_super_admin_account(): void
    {
        $admin = $this->superAdmin();
        $manager = $this->userWithPermissions(['users.view', 'users.update']);

        Livewire::actingAs($manager)->test(Users::class)
            ->call('edit', $admin->id)
            ->assertForbidden();
    }

    public function test_the_create_permission_cannot_be_used_to_overwrite_an_existing_user(): void
    {
        $victim = User::factory()->create(['email' => 'victim@rrt.sa']);
        $creator = $this->userWithPermissions(['users.view', 'users.create']);

        Livewire::actingAs($creator)->test(Users::class)
            ->call('create')
            ->set('editingId', $victim->id)
            ->set('name', 'x')
            ->set('email', 'victim@rrt.sa')
            ->set('password', 'new-password')
            ->set('roleId', (string) Role::factory()->create()->id)
            ->call('save')
            ->assertForbidden();
    }

    public function test_a_roles_manager_cannot_turn_a_role_into_a_super_role(): void
    {
        $manager = $this->userWithPermissions(['roles.view', 'roles.update']);

        Livewire::actingAs($manager)->withQueryParams(['role' => $manager->role_id])->test(Roles::class)
            ->set('isSuper', true)
            ->call('save')
            ->assertForbidden();

        $this->assertFalse($manager->role->fresh()->is_super);
    }

    public function test_the_last_active_super_admin_cannot_demote_or_deactivate_themselves(): void
    {
        $admin = $this->superAdmin();
        $employeeRole = Role::factory()->create();

        Livewire::actingAs($admin)->test(Users::class)
            ->call('edit', $admin->id)
            ->set('roleId', (string) $employeeRole->id)
            ->call('save')
            ->assertHasErrors('roleId');

        $this->assertTrue($admin->fresh()->isSuperAdmin());
    }

    public function test_a_deactivated_user_cannot_keep_using_an_open_page(): void
    {
        $project = Project::factory()->create();
        $section = Section::factory()->for($project)->create();
        $member = $this->userWithPermissions(['projects.view', 'tasks.create']);
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);

        $page = Livewire::actingAs($member)->test(Show::class, ['project' => $project]);
        $member->update(['is_active' => false]);

        $page->set('quickAdd.section-'.$section->id, 'مهمة بعد الإيقاف')
            ->call('addTask', 'section-'.$section->id);

        $this->assertDatabaseMissing('tasks', ['title' => 'مهمة بعد الإيقاف']);
    }

    public function test_invalid_enum_values_from_the_browser_are_rejected_not_crashing(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create();
        $section = Section::factory()->for($project)->create();

        Livewire::actingAs($project->owner)->test(Show::class, ['project' => $project])
            ->call('setStatus', $task->id, 'hacked')
            ->assertStatus(422);

        Livewire::actingAs($project->owner)->test(Show::class, ['project' => $project])
            ->call('setSectionColor', $section->id, 'hacked')
            ->assertStatus(422);
    }
}
