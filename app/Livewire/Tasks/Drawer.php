<?php

namespace App\Livewire\Tasks;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Activity;
use App\Models\Comment;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use App\Support\SprintPlanner;
use App\Support\TaskWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Side panel with everything about one task. Opened from any page with:
 * $dispatch('open-task', { id: 5 }). The task id is kept in the URL so the link can be shared.
 */
class Drawer extends Component
{
    /**
     * Locked: the browser may only change it through open(), which checks access.
     */
    #[Locked]
    #[Url(as: 'task', except: null)]
    public ?int $taskId = null;

    public string $title = '';

    public string $description = '';

    public string $newSubtask = '';

    public string $newComment = '';

    public function mount(): void
    {
        if ($this->taskId !== null && ! $this->loadTask($this->taskId)) {
            $this->taskId = null;
        }
    }

    #[On('open-task')]
    public function open(int $id): void
    {
        if ($this->loadTask($id)) {
            $this->taskId = $id;
        }
    }

    public function close(): void
    {
        $this->taskId = null;
        $this->reset('title', 'description', 'newSubtask', 'newComment');
    }

    #[Computed]
    public function task(): ?Task
    {
        if ($this->taskId === null) {
            return null;
        }

        $task = Task::with(['project.members', 'project.sections', 'section', 'assignees', 'subtasks', 'creator', 'meeting', 'sprint'])
            ->find($this->taskId);

        return $task !== null && Auth::user()->can('view', $task->project) ? $task : null;
    }

    #[Computed]
    public function canUpdate(): bool
    {
        return $this->task !== null && Auth::user()->can('updateTasks', $this->task->project);
    }

    /**
     * Comments and activity merged into one timeline, newest last.
     *
     * @return Collection<int, Comment|Activity>
     */
    #[Computed]
    public function timeline(): Collection
    {
        if ($this->task === null) {
            return collect();
        }

        return $this->task->comments()->with('user')->get()
            ->concat($this->task->activities()->with('user')->get())
            ->sortBy('created_at')
            ->values();
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, User>
     */
    #[Computed]
    public function members(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->task?->project->members()->active()->orderBy('name')->get() ?? new \Illuminate\Database\Eloquent\Collection;
    }

    /**
     * Open sprints the viewer may put this task in. Empty when they may not plan sprints.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Sprint>
     */
    #[Computed]
    public function sprints(): \Illuminate\Database\Eloquent\Collection
    {
        if (! $this->canUpdate || ! Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update)) {
            return new \Illuminate\Database\Eloquent\Collection;
        }

        return Sprint::open()->orderBy('starts_on')->get();
    }

    /**
     * Put the task in a sprint (with the sprint's date rule) or take it out ('').
     */
    public function setSprint(string $sprintId): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update), 403);

        $task = $this->editableTask();
        $planner = new SprintPlanner(Auth::user());

        if ($sprintId === '') {
            if ($task->sprint_id !== null) {
                $planner->remove($task);
            }
        } else {
            $sprint = Sprint::open()->findOrFail((int) $sprintId);
            $oldDate = $task->due_date?->toDateString();

            if ($task->sprint_id !== $sprint->id) {
                $planner->add($sprint, collect([$task]));
            }

            if ($oldDate !== $task->fresh()->due_date?->toDateString()) {
                $this->dispatch('toast', message: 'تغير تاريخ المهمة إلى '.$task->fresh()->due_date->translatedFormat('j F').' عشان تكون داخل '.$sprint->name);
            }
        }

        $this->changed();
    }

    public function updatedTitle(): void
    {
        $task = $this->editableTask();
        $title = trim($this->title);

        if ($title === '' || $title === $task->title) {
            $this->title = $task->title;

            return;
        }

        $task->update(['title' => mb_substr($title, 0, 255)]);
        $task->logActivity(Auth::user(), 'عدّل العنوان');
        $this->changed();
    }

    public function updatedDescription(): void
    {
        $task = $this->editableTask();
        $description = mb_substr(trim($this->description), 0, 10000) ?: null;

        if ($description !== $task->description) {
            $task->update(['description' => $description]);
            $task->logActivity(Auth::user(), 'عدّل الوصف');
            $this->changed();
        }
    }

    public function setStatus(string $status): void
    {
        $wanted = TaskStatus::tryFrom($status) ?? abort(422);
        $result = $this->workflow()->changeStatus($this->editableTask(), $wanted);

        if ($wanted === TaskStatus::Done && $result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'هذا المشروع يحتاج مراجعة، فالمهمة انتقلت لـ"مراجعة"');
        }

        $this->changed();
    }

    public function toggleComplete(): void
    {
        $result = $this->workflow()->toggleComplete($this->editableTask());

        if ($result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'المهمة انتقلت للمراجعة وبيوصل إشعار لمالك المشروع');
        }

        $this->changed();
    }

    public function setSection(int $sectionId): void
    {
        $task = $this->editableTask();
        $section = $task->project->sections()->findOrFail($sectionId);

        $task->update([
            'section_id' => $section->id,
            'section_position' => (int) $section->tasks()->max('section_position') + 1,
        ]);
        $task->logActivity(Auth::user(), 'نقل المهمة إلى قسم '.$section->name);
        $this->changed();
    }

    public function setPriority(string $priority): void
    {
        $task = $this->editableTask();
        $task->update(['priority' => TaskPriority::tryFrom($priority) ?? abort(422)]);
        $task->logActivity(Auth::user(), 'غيّر الأولوية إلى '.$task->priority->label());
        $this->changed();
    }

    public function setDueDate(?string $date): void
    {
        $task = $this->editableTask();
        $date = $date ?: null;

        validator(['date' => $date], ['date' => ['nullable', 'date']])->validate();

        $task->update(['due_date' => $date]);
        $task->logActivity(Auth::user(), $date ? 'حدد التاريخ '.$task->due_date->translatedFormat('j F') : 'شال التاريخ');
        $this->changed();
    }

    public function toggleAssignee(int $userId): void
    {
        abort_unless($this->members->contains('id', $userId), 422);

        $this->workflow()->toggleAssignee($this->editableTask(), $userId);
        $this->changed();
    }

    /**
     * Mark one assignee as the main responsible person (the star).
     */
    public function makeResponsible(int $userId): void
    {
        $task = $this->editableTask();
        $ids = $task->assignees->pluck('id')->all();

        abort_unless(in_array($userId, $ids, true), 422);

        $task->syncAssignees($ids, $userId);
        $task->logActivity(Auth::user(), 'جعل '.User::find($userId)?->name.' المسؤول الرئيسي');
        $this->changed();
    }

    public function addSubtask(): void
    {
        $task = $this->editableTask();
        $title = trim($this->newSubtask);

        if ($title === '') {
            return;
        }

        $task->subtasks()->create([
            'title' => mb_substr($title, 0, 255),
            'position' => (int) $task->subtasks()->max('position') + 1,
        ]);

        $this->newSubtask = '';
        $this->changed();
    }

    public function toggleSubtask(int $subtaskId): void
    {
        $subtask = $this->editableTask()->subtasks()->findOrFail($subtaskId);
        $subtask->update(['is_done' => ! $subtask->is_done]);
        $this->changed();
    }

    public function deleteSubtask(int $subtaskId): void
    {
        $this->editableTask()->subtasks()->whereKey($subtaskId)->delete();
        $this->changed();
    }

    public function addComment(): void
    {
        $task = $this->task;

        abort_if($task === null, 404);
        $this->authorize('view', $task->project);

        $body = trim($this->newComment);

        if ($body === '') {
            return;
        }

        $this->workflow()->comment($task, mb_substr($body, 0, 5000));
        $this->newComment = '';
        $this->changed();
    }

    public function deleteTask(): void
    {
        $task = $this->task;

        abort_if($task === null, 404);
        $this->authorize('deleteTasks', $task->project);

        $task->delete();
        $this->close();
        $this->dispatch('task-updated');
    }

    public function render(): View
    {
        return view('livewire.tasks.drawer');
    }

    private function loadTask(int $id): bool
    {
        $task = Task::with('project')->find($id);

        if ($task === null || Auth::user()->cannot('view', $task->project)) {
            return false;
        }

        $this->title = $task->title;
        $this->description = (string) $task->description;
        unset($this->task, $this->timeline, $this->members, $this->canUpdate);

        return true;
    }

    private function editableTask(): Task
    {
        $task = $this->task;

        abort_if($task === null, 404);
        $this->authorize('updateTasks', $task->project);

        return $task;
    }

    private function changed(): void
    {
        unset($this->task, $this->timeline);
        $this->dispatch('task-updated');
    }

    private function workflow(): TaskWorkflow
    {
        return new TaskWorkflow(Auth::user());
    }
}
