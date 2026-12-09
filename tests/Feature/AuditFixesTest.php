<?php

namespace Tests\Feature;

use App\Enums\ProjectRole;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Livewire\Notifications;
use App\Livewire\Profile;
use App\Livewire\Projects\Settings;
use App\Livewire\Projects\Show;
use App\Livewire\Tasks\Drawer;
use App\Models\Project;
use App\Models\Role;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigest;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskMentioned;
use App\Support\TaskWorkflow;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Behaviour fixed during the audit: production robustness, edge cases and missing pieces.
 */
class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_bell_entry_is_written_now_and_the_email_waits_in_the_queue(): void
    {
        config(['queue.default' => 'database']);

        $project = Project::factory()->create();
        $member = User::factory()->create();
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($project)->create();

        (new TaskWorkflow($project->owner))->assign($task, [$member->id]);

        $this->assertSame(1, $member->notifications()->count());
        $this->assertSame(1, DB::table('jobs')->count());
    }

    public function test_validation_messages_are_in_arabic(): void
    {
        Livewire::actingAs($this->superAdmin())->test(Users::class)
            ->call('create')
            ->call('save')
            ->assertSee('حقل الاسم مطلوب');
    }

    public function test_a_mention_followed_by_a_full_stop_still_notifies(): void
    {
        Notification::fake();
        $project = Project::factory()->create();
        $faisal = User::factory()->create(['username' => 'فيصل']);
        $project->members()->attach($faisal, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($project)->create();

        (new TaskWorkflow($project->owner))->comment($task, 'جاهزة للمراجعة يا @فيصل.');

        Notification::assertSentTo($faisal, TaskMentioned::class);
    }

    public function test_tasks_in_archived_projects_leave_my_tasks_and_the_morning_email(): void
    {
        Notification::fake();
        $user = $this->userWithPermissions(['projects.view']);
        $archived = Project::factory()->create(['archived_at' => now()]);
        $task = Task::factory()->for($archived)->create(['title' => 'مهمة قديمة', 'due_date' => today()->subDay()]);
        $task->syncAssignees([$user->id]);

        $this->actingAs($user)->get(route('my-tasks'))->assertOk()->assertDontSee('مهمة قديمة');
        $this->artisan('tasks:daily-digest')->assertSuccessful();

        Notification::assertNotSentTo($user, DailyDigest::class);
    }

    public function test_tasks_that_lost_their_section_still_show_in_the_list(): void
    {
        $project = Project::factory()->create();
        Section::factory()->for($project)->create();
        Task::factory()->for($project)->create(['title' => 'مهمة يتيمة', 'section_id' => null]);

        Livewire::actingAs($project->owner)->test(Show::class, ['project' => $project])
            ->assertSee('بدون قسم')
            ->assertSee('مهمة يتيمة');
    }

    public function test_an_archived_project_says_so(): void
    {
        $project = Project::factory()->create(['archived_at' => now()]);

        $this->actingAs($project->owner)->get(route('projects.show', $project))->assertOk()->assertSee('المشروع مؤرشف');
    }

    public function test_a_manager_who_makes_a_project_private_without_being_a_member_is_sent_back_to_the_list(): void
    {
        $project = Project::factory()->create();
        $manager = $this->userWithPermissions(['projects.view', 'projects.update']);

        Livewire::actingAs($manager)->test(Settings::class, ['project' => $project])
            ->set('visibility', 'private')
            ->call('save')
            ->assertRedirect(route('projects.index'));
    }

    public function test_opening_a_notification_for_a_deleted_task_explains_instead_of_failing(): void
    {
        $project = Project::factory()->create();
        $member = User::factory()->create();
        $project->members()->attach($member, ['role' => ProjectRole::Member->value]);
        $task = Task::factory()->for($project)->create();
        $member->notifyNow(new TaskAssigned($task, $project->owner));
        $task->delete();

        Livewire::actingAs($member)->test(Notifications::class)
            ->call('openNotification', $member->notifications()->first()->id)
            ->assertDispatched('toast')
            ->assertNoRedirect();
    }

    public function test_users_can_change_their_own_password_with_the_current_one(): void
    {
        $user = User::factory()->create();

        Livewire::actingAs($user)->test(Profile::class)
            ->set('currentPassword', 'wrong')
            ->set('password', 'new-password-1')
            ->set('passwordConfirmation', 'new-password-1')
            ->call('changePassword')
            ->assertHasErrors('currentPassword')
            ->set('currentPassword', 'password')
            ->call('changePassword')
            ->assertHasNoErrors();

        $this->assertTrue(Hash::check('new-password-1', $user->fresh()->password));
    }

    public function test_the_mention_handle_must_be_unique(): void
    {
        User::factory()->create(['username' => 'فيصل']);

        Livewire::actingAs(User::factory()->create())->test(Profile::class)
            ->set('username', 'فيصل')
            ->call('saveProfile')
            ->assertHasErrors('username');
    }

    public function test_sign_in_ignores_email_letter_case(): void
    {
        User::factory()->create(['email' => 'ahmed@rrt.sa']);

        Livewire::test(Login::class)
            ->set('email', 'Ahmed@RRT.sa')
            ->set('password', 'password')
            ->call('login')
            ->assertHasNoErrors();

        $this->assertAuthenticated();
    }

    public function test_emails_are_stored_in_lower_case_so_duplicates_are_caught(): void
    {
        User::factory()->create(['email' => 'ahmed@rrt.sa']);

        Livewire::actingAs($this->superAdmin())->test(Users::class)
            ->call('create')
            ->set('name', 'أحمد')
            ->set('email', 'AHMED@rrt.sa')
            ->set('password', 'password-1')
            ->set('roleId', (string) Role::factory()->create()->id)
            ->call('save')
            ->assertHasErrors('email');
    }

    public function test_a_malformed_quick_add_key_is_rejected(): void
    {
        $project = Project::factory()->create();

        Livewire::actingAs($project->owner)->test(Show::class, ['project' => $project])
            ->set('quickAdd.oops', 'x')
            ->call('addTask', 'oops')
            ->assertStatus(422);
    }

    public function test_viewers_can_comment_but_not_edit(): void
    {
        $project = Project::factory()->create();
        $task = Task::factory()->for($project)->create();
        $viewer = $this->userWithPermissions(['projects.view', 'tasks.update']);
        $project->members()->attach($viewer, ['role' => ProjectRole::Viewer->value]);

        Livewire::actingAs($viewer)->test(Drawer::class)
            ->call('open', $task->id)
            ->set('newComment', 'ملاحظة')
            ->call('addComment')
            ->assertOk()
            ->call('setStatus', 'done')
            ->assertForbidden();

        $this->assertSame(1, $task->comments()->count());
    }
}
