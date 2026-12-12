<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Starting roles. They can all be changed later from the roles screen.
     */
    public function run(): void
    {
        Role::updateOrCreate(['name' => 'مدير النظام'], [
            'description' => 'كل الصلاحيات',
            'is_super' => true,
        ]);

        Role::updateOrCreate(['name' => 'مدير مشاريع'], ['description' => 'يدير المشاريع والمهام والاجتماعات'])
            ->syncPermissions([
                'projects.view', 'projects.create', 'projects.update', 'projects.delete',
                'tasks.view', 'tasks.create', 'tasks.update', 'tasks.delete',
                'sprints.view', 'sprints.create', 'sprints.update', 'sprints.delete',
                'meetings.view', 'meetings.create',
                'users.view',
            ]);

        Role::updateOrCreate(['name' => 'موظف'], ['description' => 'يشتغل على المهام في مشاريعه'])
            ->syncPermissions([
                'projects.view', 'projects.create',
                'tasks.view', 'tasks.create', 'tasks.update',
                'sprints.view',
                'meetings.view',
            ]);
    }
}
