<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Livewire\Projects\Show;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskSentToReview;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class ProjectPageTest extends TestCase
{
    use RefreshDatabase;

    private Project $project;

    private Section $design;

    private Section $development;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->project = Project::factory()->create(['default_view' => 'list']);
        $this->design = Section::factory()->for($this->project)->create(['name' => 'تصميم', 'position' => 0]);
        $this->development = Section::factory()->for($this->project)->create(['name' => 'تطوير', 'position' => 1]);
        $this->member = $this->userWithPermissions(['projects.view', 'tasks.view', 'tasks.create', 'tasks.update']);
        $this->project->members()->attach($this->member, ['role' => ProjectRole::Member->value]);
    }

    public function test_each_member_gets_their_own_saved_view(): void
    {
        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->assertSet('view', 'list')
            ->set('view', 'board');

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])->assertSet('view', 'board');
        Livewire::actingAs($this->project->owner)->test(Show::class, ['project' => $this->project])->assertSet('view', 'list');
    }

    public function test_the_list_groups_tasks_by_section_and_the_board_by_status(): void
    {
        Task::factory()->for($this->project)->create(['title' => 'شاشة الدخول', 'section_id' => $this->design->id, 'status' => TaskStatus::Review]);

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->assertSeeInOrder(['تصميم', 'شاشة الدخول', 'تطوير']);

        Livewire::actingAs($this->member)->withQueryParams(['view' => 'board'])->test(Show::class, ['project' => $this->project])
            ->assertSeeInOrder(['مراجعة', 'تصميم', 'شاشة الدخول', 'منتهي']);
    }

    public function test_quick_add_creates_a_task_at_the_end_of_the_section(): void
    {
        Task::factory()->for($this->project)->create(['section_id' => $this->design->id, 'section_position' => 4]);

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->set('quickAdd.section-'.$this->design->id, 'مهمة جديدة')
            ->call('addTask', 'section-'.$this->design->id)
            ->assertSet('quickAdd.section-'.$this->design->id, '');

        $task = Task::firstWhere('title', 'مهمة جديدة');
        $this->assertSame($this->design->id, $task->section_id);
        $this->assertSame(5, $task->section_position);
        $this->assertSame(TaskStatus::New, $task->status);
        $this->assertSame($this->member->id, $task->created_by);
    }

    public function test_quick_add_on_the_board_uses_the_column_status(): void
    {
        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->set('view', 'board')
            ->set('quickAdd.status-in_progress', 'بدأنا فيها')
            ->call('addTask', 'status-in_progress');

        $this->assertSame(TaskStatus::InProgress, Task::firstWhere('title', 'بدأنا فيها')->status);
    }

    public function test_dragging_a_row_to_another_section_moves_it_there_at_that_position(): void
    {
        $first = Task::factory()->for($this->project)->create(['section_id' => $this->development->id, 'section_position' => 0]);
        $second = Task::factory()->for($this->project)->create(['section_id' => $this->development->id, 'section_position' => 1]);
        $moved = Task::factory()->for($this->project)->create(['section_id' => $this->design->id]);

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->call('sortInSection', $moved->id, 1, $this->development->id);

        $this->assertSame($this->development->id, $moved->fresh()->section_id);
        $this->assertSame(
            [$first->id, $moved->id, $second->id],
            Task::where('section_id', $this->development->id)->orderBy('section_position')->pluck('id')->all(),
        );
    }

    public function test_dragging_a_card_to_another_column_changes_its_status(): void
    {
        $task = Task::factory()->for($this->project)->create(['status' => TaskStatus::New]);

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->set('view', 'board')
            ->call('sortInStatus', $task->id, 0, 'in_progress');

        $this->assertSame(TaskStatus::InProgress, $task->fresh()->status);
    }

    public function test_finishing_a_task_in_a_review_project_sends_it_to_review_and_notifies_the_owner(): void
    {
        Notification::fake();
        $this->project->update(['review_required' => true]);
        $task = Task::factory()->for($this->project)->create(['status' => TaskStatus::InProgress, 'created_by' => $this->member->id]);

        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->call('setStatus', $task->id, 'done')
            ->assertDispatched('toast');

        $this->assertSame(TaskStatus::Review, $task->fresh()->status);
        $this->assertNull($task->fresh()->completed_at);
        Notification::assertSentTo($this->project->owner, TaskSentToReview::class);
        Notification::assertNotSentTo($this->member, TaskSentToReview::class);
    }

    public function test_the_owner_can_approve_a_task_in_a_review_project(): void
    {
        $this->project->update(['review_required' => true]);
        $task = Task::factory()->for($this->project)->create(['status' => TaskStatus::Review]);

        Livewire::actingAs($this->project->owner)->test(Show::class, ['project' => $this->project])
            ->call('toggleComplete', $task->id);

        $this->assertSame(TaskStatus::Done, $task->fresh()->status);
        $this->assertNotNull($task->fresh()->completed_at);
    }

    public function test_assigning_a_member_notifies_them(): void
    {
        Notification::fake();
        $task = Task::factory()->for($this->project)->create();

        Livewire::actingAs($this->project->owner)->test(Show::class, ['project' => $this->project])
            ->call('toggleAssignee', $task->id, $this->member->id);

        $this->assertTrue($task->assignees()->whereKey($this->member->id)->wherePivot('is_owner', true)->exists());
        Notification::assertSentTo($this->member, TaskAssigned::class);
    }

    public function test_only_project_members_can_be_assigned(): void
    {
        $task = Task::factory()->for($this->project)->create();
        $outsider = User::factory()->create();

        Livewire::actingAs($this->project->owner)->test(Show::class, ['project' => $this->project])
            ->call('toggleAssignee', $task->id, $outsider->id)
            ->assertStatus(422);
    }

    public function test_the_assignee_filter_shows_only_my_tasks(): void
    {
        $mine = Task::factory()->for($this->project)->create(['title' => 'مهمتي', 'section_id' => $this->design->id]);
        $mine->syncAssignees([$this->member->id]);
        Task::factory()->for($this->project)->create(['title' => 'مهمة غيري', 'section_id' => $this->design->id]);

        // Rows are child components that stay on the page while they don't change, so check a fresh render.
        Livewire::actingAs($this->member)->withQueryParams(['assignee' => 'me'])->test(Show::class, ['project' => $this->project])
            ->assertSee('مهمتي')
            ->assertDontSee('مهمة غيري');
    }

    public function test_deleting_a_section_moves_its_tasks_to_the_first_remaining_section(): void
    {
        $task = Task::factory()->for($this->project)->create(['section_id' => $this->design->id]);

        Livewire::actingAs($this->project->owner)->test(Show::class, ['project' => $this->project])
            ->call('deleteSection', $this->design->id);

        $this->assertModelMissing($this->design);
        $this->assertSame($this->development->id, $task->fresh()->section_id);
    }

    public function test_members_cannot_manage_sections(): void
    {
        Livewire::actingAs($this->member)->test(Show::class, ['project' => $this->project])
            ->set('newSectionName', 'قسم جديد')
            ->call('addSection')
            ->assertForbidden();
    }
}
