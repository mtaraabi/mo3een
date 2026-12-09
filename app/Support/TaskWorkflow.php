<?php

namespace App\Support;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use App\Notifications\TaskAssigned;
use App\Notifications\TaskMentioned;
use App\Notifications\TaskSentToReview;
use Illuminate\Support\Facades\Gate;

/**
 * Task changes that carry rules or side effects: the review step, notifications and the activity log.
 * Used by the list, the board, the task drawer and meeting mode so they all behave the same.
 */
class TaskWorkflow
{
    public function __construct(private User $actor) {}

    /**
     * Create a task at the end of its section and status column.
     *
     * @param  array<int, int>  $assigneeIds
     */
    public function create(Project $project, string $title, ?Section $section = null, TaskStatus $status = TaskStatus::New, array $assigneeIds = [], ?string $dueDate = null, ?int $meetingId = null): Task
    {
        $section ??= $project->sections()->first();

        $task = $project->tasks()->create([
            'title' => $title,
            'section_id' => $section?->id,
            'meeting_id' => $meetingId,
            'created_by' => $this->actor->id,
            'status' => $status,
            'due_date' => $dueDate,
            'section_position' => (int) $project->tasks()->where('section_id', $section?->id)->max('section_position') + 1,
            'status_position' => (int) $project->tasks()->where('status', $status)->max('status_position') + 1,
            'completed_at' => $status === TaskStatus::Done ? now() : null,
        ]);

        $task->logActivity($this->actor, 'أنشأ المهمة');

        if ($assigneeIds !== []) {
            $this->assign($task, $assigneeIds);
        }

        return $task;
    }

    /**
     * Move a task to a status. When the project requires review and the actor may not approve,
     * "done" becomes "review" instead. Returns the status the task ended up in.
     */
    public function changeStatus(Task $task, TaskStatus $status): TaskStatus
    {
        if ($status === TaskStatus::Done && Gate::forUser($this->actor)->denies('approveTasks', $task->project)) {
            $status = TaskStatus::Review;
        }

        if ($task->status === $status) {
            return $status;
        }

        $task->moveToStatus($status);
        $task->logActivity($this->actor, 'غيّر الحالة إلى '.$status->label());

        if ($status === TaskStatus::Review) {
            $this->notifyReviewers($task);
        }

        return $status;
    }

    public function toggleComplete(Task $task): TaskStatus
    {
        return $this->changeStatus($task, $task->isDone() ? TaskStatus::InProgress : TaskStatus::Done);
    }

    /**
     * Replace the assignees and notify the newly added ones.
     *
     * @param  array<int, int>  $userIds
     */
    public function assign(Task $task, array $userIds, ?int $ownerId = null): void
    {
        $before = $task->assignees()->pluck('users.id')->all();

        $task->syncAssignees($userIds, $ownerId);

        $added = array_diff($userIds, $before);
        $removed = array_diff($before, $userIds);

        if ($added !== [] || $removed !== []) {
            $task->logActivity($this->actor, 'عدّل المكلفين');
        }

        User::whereKey($added)
            ->whereKeyNot($this->actor->id)
            ->each(fn (User $user) => $user->notify(new TaskAssigned($task, $this->actor)));
    }

    public function toggleAssignee(Task $task, int $userId): void
    {
        $ids = $task->assignees()->pluck('users.id')->all();
        $ids = in_array($userId, $ids, true) ? array_values(array_diff($ids, [$userId])) : [...$ids, $userId];

        $this->assign($task, $ids, $task->responsible()?->id);
    }

    public function comment(Task $task, string $body): void
    {
        $task->comments()->create(['user_id' => $this->actor->id, 'body' => $body]);

        $handles = Mentions::extract($body);

        if ($handles === []) {
            return;
        }

        $task->project->members()
            ->whereKeyNot($this->actor->id)
            ->get()
            ->filter(fn (User $user): bool => collect($handles)->contains(fn (string $handle): bool => Mentions::same($user->mentionHandle(), $handle)))
            ->each(fn (User $user) => $user->notify(new TaskMentioned($task, $this->actor)));
    }

    private function notifyReviewers(Task $task): void
    {
        $reviewerIds = $task->project->members()
            ->wherePivot('role', ProjectRole::Owner->value)
            ->pluck('users.id')
            ->push($task->created_by)
            ->filter()
            ->unique()
            ->reject(fn (int $id): bool => $id === $this->actor->id);

        User::whereKey($reviewerIds)->each(fn (User $user) => $user->notify(new TaskSentToReview($task, $this->actor)));
    }
}
