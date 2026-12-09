<?php

namespace Tests\Feature;

use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Users;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_need_their_view_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['projects.view']));

        $this->get(route('admin.users'))->assertForbidden();
        $this->get(route('admin.roles'))->assertForbidden();
    }

    public function test_saving_the_permission_table_updates_what_the_role_allows(): void
    {
        $role = Role::factory()->create(['name' => 'مدير عام']);
        $admin = $this->userWithPermissions(['roles.view', 'roles.update']);

        Livewire::actingAs($admin)->withQueryParams(['role' => $role->id])->test(Roles::class)
            ->set('permissions', ['projects.view', 'projects.create', 'users.view'])
            ->call('save')
            ->assertHasNoErrors();

        $member = User::factory()->create(['role_id' => $role->id]);
        $this->actingAs($member)->get(route('admin.users'))->assertOk();
        $this->actingAs($member)->get(route('admin.roles'))->assertForbidden();
    }

    public function test_a_role_with_users_cannot_be_deleted(): void
    {
        $role = Role::factory()->create();
        User::factory()->create(['role_id' => $role->id]);

        Livewire::actingAs($this->superAdmin())->withQueryParams(['role' => $role->id])->test(Roles::class)
            ->call('delete');

        $this->assertModelExists($role);
    }

    public function test_the_last_super_role_cannot_lose_its_powers(): void
    {
        $admin = $this->superAdmin();

        Livewire::actingAs($admin)->withQueryParams(['role' => $admin->role_id])->test(Roles::class)
            ->set('isSuper', false)
            ->call('save')
            ->assertHasErrors('isSuper');

        $this->assertTrue($admin->role->fresh()->is_super);
    }

    public function test_an_admin_can_create_a_user(): void
    {
        $role = Role::factory()->create();

        Livewire::actingAs($this->userWithPermissions(['users.view', 'users.create']))->test(Users::class)
            ->call('create')
            ->set('name', 'فيصل شعبان')
            ->set('username', 'فيصل')
            ->set('email', 'faisal@rrt.sa')
            ->set('password', 'secret-pass')
            ->set('roleId', (string) $role->id)
            ->call('save')
            ->assertHasNoErrors();

        $user = User::firstWhere('email', 'faisal@rrt.sa');
        $this->assertSame($role->id, $user->role_id);
        $this->assertTrue(Hash::check('secret-pass', $user->password));
    }

    public function test_usernames_cannot_contain_spaces(): void
    {
        Livewire::actingAs($this->userWithPermissions(['users.view', 'users.create']))->test(Users::class)
            ->call('create')
            ->set('name', 'فيصل')
            ->set('username', 'فيصل شعبان')
            ->set('email', 'faisal@rrt.sa')
            ->set('password', 'secret-pass')
            ->set('roleId', (string) Role::factory()->create()->id)
            ->call('save')
            ->assertHasErrors('username');
    }

    public function test_editing_users_needs_the_update_permission(): void
    {
        Livewire::actingAs($this->userWithPermissions(['users.view']))->test(Users::class)
            ->call('edit', User::factory()->create()->id)
            ->assertForbidden();
    }
}
