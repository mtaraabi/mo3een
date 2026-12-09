<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskMentioned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class TaskDrawerTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_mention_in_a_comment_notifies_that_member(): void
    {
        Notification::fake();
        $project = Project::factory()->create();
        $faisal = User::factory()->create(['username' => 'فيصل']);
        $project->members()->attach($faisal, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($project)->create();

        Livewire::actingAs($project->owner)->test(Drawer::class)
            ->call('open', $task->id)
            ->set('newComment', '@فيصل لا تنسى نسخة الجوال')
            ->call('addComment');

        $this->assertSame('@فيصل لا تنسى نسخة الجوال', $task->comments()->value('body'));
        Notification::assertSentTo($faisal, TaskMentioned::class);
    }

    public function test_the_drawer_will_not_open_a_task_from_a_private_project_of_others(): void
    {
        $task = Task::factory()->for(Project::factory()->private())->create();

        Livewire::actingAs($this->superAdmin())->test(Drawer::class)
            ->call('open', $task->id)
            ->assertSet('taskId', null);
    }

    public function test_the_star_moves_the_responsible_role_between_assignees(): void
    {
        $project = Project::factory()->create();
        $first = User::factory()->create();
        $second = User::factory()->create();
        $project->members()->attach([$first->id => ['role' => 'member'], $second->id => ['role' => 'member']]);
        $task = Task::factory()->for($project)->create();
        $task->syncAssignees([$first->id, $second->id]);

        Livewire::actingAs($project->owner)->test(Drawer::class)
            ->call('open', $task->id)
            ->call('makeResponsible', $second->id);

        $this->assertSame($second->id, $task->fresh()->responsible()->id);
    }

    public function test_subtasks_can_be_added_and_ticked(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create();

        $drawer = Livewire::actingAs($project->owner)->test(Drawer::class)
            ->call('open', $task->id)
            ->set('newSubtask', 'زر Apple Pay')
            ->call('addSubtask');

        $subtask = $task->subtasks()->first();
        $drawer->call('toggleSubtask', $subtask->id);

        $this->assertSame('زر Apple Pay', $subtask->title);
        $this->assertTrue($subtask->fresh()->is_done);
    }
}
