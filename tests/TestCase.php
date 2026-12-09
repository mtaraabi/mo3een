<?php

namespace Tests;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * A user whose role has exactly the given "module.action" permissions.
     *
     * @param  array<int, string>  $permissions
     */
    protected function userWithPermissions(array $permissions = []): User
    {
        $role = Role::factory()->create();
        $role->syncPermissions($permissions);

        return User::factory()->create(['role_id' => $role->id]);
    }

    protected function superAdmin(): User
    {
        return User::factory()->create(['role_id' => Role::factory()->super()->create()->id]);
    }
}
