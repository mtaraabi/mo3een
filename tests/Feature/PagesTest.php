<?php

namespace Tests\Feature;

use App\Livewire\Tasks\Drawer;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Opens every page with the demo data, to catch broken views.
 */
class PagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_page_renders_for_the_admin_with_demo_data(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $admin = User::firstWhere('email', 'admin@rrt.sa');
        $project = Project::firstWhere('name', 'RMS 4 — تحسينات');
        $meeting = Meeting::factory()->for($project)->create(['title' => 'اجتماع الأحد']);

        $this->actingAs($admin);

        $this->get(route('my-tasks'))->assertOk()->assertSee('مهامي')->assertSee('تنتظر مراجعتي');
        $this->get(route('projects.index'))->assertOk()->assertSee('RMS 4');
        $this->get(route('projects.show', $project))->assertOk()->assertSee('تعديل صفحة الدفع');
        $this->get(route('projects.show', ['project' => $project, 'view' => 'board']))->assertOk()->assertSee('قيد التنفيذ');
        $this->get(route('projects.show', ['project' => $project, 'task' => Task::first()->id]))->assertOk()->assertSee('التعليقات والنشاط');
        $this->get(route('projects.settings', $project))->assertOk()->assertSee('الأعضاء');
        $this->get(route('meetings.index'))->assertOk()->assertSee('اجتماع الأحد');
        $this->get(route('meetings.show', $meeting))->assertOk()->assertSee('البنود');
        $this->get(route('notifications'))->assertOk();
        $this->get(route('admin.users'))->assertOk()->assertSee('أحمد سالم');
        $this->get(route('admin.roles'))->assertOk()->assertSee('مدير مشاريع');
    }

    public function test_the_drawer_renders_every_part_of_a_busy_task(): void
    {
        $this->seed([DatabaseSeeder::class, DemoSeeder::class]);
        $admin = User::firstWhere('email', 'admin@rrt.sa');
        $task = Task::firstWhere('title', 'تقرير المبيعات الشهري');
        $task->subtasks()->create(['title' => 'جمع الأرقام']);
        $task->comments()->create(['user_id' => $admin->id, 'body' => 'تمام يا @أحمد']);

        Livewire::actingAs($admin)->withQueryParams(['task' => $task->id])->test(Drawer::class)
            ->assertSee('جمع الأرقام')
            ->assertSee('تمام يا')
            ->assertSee('سارة خالد');
    }
}
