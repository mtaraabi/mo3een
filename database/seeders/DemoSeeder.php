<?php

namespace Database\Seeders;

use App\Enums\Color;
use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Sample people, projects and tasks to try the app: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', env('ADMIN_EMAIL', 'admin@rrt.sa'))->firstOrFail();
        $employeeRole = Role::where('name', 'موظف')->first();

        $ahmed = User::updateOrCreate(['email' => 'ahmed@rrt.sa'], [
            'name' => 'أحمد سالم', 'username' => 'أحمد', 'password' => 'password', 'role_id' => $employeeRole?->id,
        ]);
        $sara = User::updateOrCreate(['email' => 'sara@rrt.sa'], [
            'name' => 'سارة خالد', 'username' => 'سارة', 'password' => 'password', 'role_id' => $employeeRole?->id,
        ]);

        $project = Project::create([
            'name' => 'RMS 4 — تحسينات',
            'color' => Color::Violet,
            'visibility' => ProjectVisibility::Public,
            'owner_id' => $admin->id,
            'review_required' => true,
        ]);
        $project->members()->attach([
            $admin->id => ['role' => ProjectRole::Owner->value],
            $ahmed->id => ['role' => ProjectRole::Member->value],
            $sara->id => ['role' => ProjectRole::Member->value],
        ]);
        $project->applyTemplate('operations');
        [$dashboard, $userSide] = $project->sections()->get()->all();

        $tasks = [
            [$dashboard, 'تعديل صفحة الدفع', TaskStatus::InProgress, TaskPriority::High, -1, [$ahmed->id]],
            [$dashboard, 'تقرير المبيعات الشهري', TaskStatus::Review, TaskPriority::Medium, 1, [$sara->id, $admin->id]],
            [$dashboard, 'صلاحيات المستخدمين', TaskStatus::New, TaskPriority::Medium, 6, [$admin->id]],
            [$dashboard, 'إصلاح الفلاتر', TaskStatus::Done, TaskPriority::Low, -8, [$ahmed->id]],
            [$userSide, 'تحسين شاشة الحجز', TaskStatus::InProgress, TaskPriority::Medium, 0, [$ahmed->id]],
            [$userSide, 'صفحة الملف الشخصي', TaskStatus::New, TaskPriority::Low, 11, []],
        ];

        foreach ($tasks as $position => [$section, $title, $status, $priority, $dueInDays, $assignees]) {
            $task = $project->tasks()->create([
                'section_id' => $section->id,
                'created_by' => $admin->id,
                'title' => $title,
                'status' => $status,
                'priority' => $priority,
                'due_date' => today()->addDays($dueInDays),
                'section_position' => $position,
                'status_position' => $position,
                'completed_at' => $status === TaskStatus::Done ? now() : null,
            ]);
            $task->syncAssignees($assignees);
        }

        $private = Project::create([
            'name' => 'خطة 2027 (خاص)',
            'color' => Color::Rose,
            'visibility' => ProjectVisibility::Private,
            'owner_id' => $admin->id,
        ]);
        $private->members()->attach($admin->id, ['role' => ProjectRole::Owner->value]);
        $private->applyTemplate('empty');
    }
}
