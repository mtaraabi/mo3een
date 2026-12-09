<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Meetings\Editor;
use App\Livewire\Meetings\Index;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class MeetingModeTest extends TestCase
{
    use RefreshDatabase;

    public function test_finishing_a_meeting_turns_lines_into_assigned_tasks_and_notes(): void
    {
        Notification::fake();
        $this->travelTo('2026-12-09 10:00');

        $owner = $this->userWithPermissions(['projects.view', 'meetings.view', 'meetings.create', 'tasks.create', 'tasks.update']);
        $faisal = User::factory()->create(['name' => 'فيصل شعبان', 'username' => 'فيصل']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $project->members()->attach($faisal, ['role' => ProjectRole::Member->value]);
        Section::factory()->for($project)->create(['name' => 'لوحة الإدارة', 'position' => 0]);
        $userSide = Section::factory()->for($project)->create(['name' => 'واجهة المستخدم', 'position' => 1]);
        $meeting = Meeting::factory()->for($project)->create();

        Livewire::actingAs($owner)->test(Editor::class, ['meeting' => $meeting])
            ->set('rawNotes', "تعديل صفحة الدفع @فيصل الخميس\n#واجهة_المستخدم تحسين شاشة الحجز @فيصل 15/12\nالعميل طلب عرض سعر جديد")
            ->call('finish');

        $payment = Task::firstWhere('title', 'تعديل صفحة الدفع');
        $this->assertSame('2026-12-10', $payment->due_date->toDateString());
        $this->assertSame([$faisal->id], $payment->assignees->pluck('id')->all());
        $this->assertSame($meeting->id, $payment->meeting_id);

        $booking = Task::firstWhere('title', 'تحسين شاشة الحجز');
        $this->assertSame($userSide->id, $booking->section_id);
        $this->assertSame('2026-12-15', $booking->due_date->toDateString());

        $meeting->refresh();
        $this->assertNotNull($meeting->finished_at);
        $this->assertSame('العميل طلب عرض سعر جديد', $meeting->notes);
        Notification::assertSentToTimes($faisal, TaskAssigned::class, 2);
    }

    public function test_a_finished_meeting_cannot_be_finished_again(): void
    {
        $owner = $this->userWithPermissions(['projects.view', 'meetings.view', 'meetings.create', 'tasks.create']);
        $project = Project::factory()->create(['owner_id' => $owner->id]);
        $meeting = Meeting::factory()->for($project)->create(['finished_at' => now()]);

        Livewire::actingAs($owner)->test(Editor::class, ['meeting' => $meeting])
            ->call('finish')
            ->assertForbidden();
    }

    public function test_meetings_require_the_meetings_view_permission(): void
    {
        $this->actingAs($this->userWithPermissions(['projects.view']))->get(route('meetings.index'))->assertForbidden();
    }

    public function test_meetings_of_private_projects_are_hidden_from_non_members(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'meetings.view']);
        $hidden = Meeting::factory()->for(Project::factory()->private())->create(['title' => 'اجتماع سري']);

        $this->actingAs($user)->get(route('meetings.index'))->assertOk()->assertDontSee('اجتماع سري');
        $this->actingAs($user)->get(route('meetings.show', $hidden))->assertForbidden();
    }

    public function test_creating_a_meeting_needs_task_rights_in_that_project(): void
    {
        $user = $this->userWithPermissions(['projects.view', 'meetings.view', 'meetings.create', 'tasks.create']);
        $project = Project::factory()->create();

        Livewire::actingAs($user)->test(Index::class)
            ->set('projectId', (string) $project->id)
            ->set('title', 'اجتماع')
            ->call('create')
            ->assertForbidden();
    }
}
