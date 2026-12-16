<?php

namespace App\Livewire;

use App\Enums\ProjectRole;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Support\TaskWorkflow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('مهامي')]
class MyTasks extends Component
{
    /** Show only my tasks in the active sprint. */
    #[Url(as: 'sprint', except: false)]
    public bool $currentSprintOnly = false;

    #[Computed]
    public function activeSprint(): ?Sprint
    {
        return Sprint::active();
    }

    #[On('task-updated')]
    public function refreshTasks(): void
    {
        unset($this->tasks, $this->awaitingReview);
    }

    /**
     * Open tasks assigned to me in projects I can still see.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function tasks(): Collection
    {
        $user = Auth::user();

        return Task::query()
            ->open()
            ->assignedTo($user)
            ->inActiveProjectsVisibleTo($user)
            ->when($this->currentSprintOnly && $this->activeSprint, fn (Builder $query) => $query->where('sprint_id', $this->activeSprint->id))
            ->with(['project', 'assignees', 'sprint'])
            ->orderByRaw('due_date is null')
            ->orderBy('due_date')
            ->get();
    }

    /**
     * Tasks waiting in "review" in projects I own.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function awaitingReview(): Collection
    {
        $ownedProjectIds = Project::whereHas('members', fn (Builder $query) => $query
            ->whereKey(Auth::id())
            ->where('project_user.role', ProjectRole::Owner->value))
            ->pluck('id');

        return Task::query()
            ->whereIn('project_id', $ownedProjectIds)
            ->inActiveProjectsVisibleTo(Auth::user())
            ->where('status', TaskStatus::Review)
            ->with(['project', 'assignees'])
            ->latest('updated_at')
            ->get();
    }

    /**
     * @return SupportCollection<string, array{label: string, icon: string, tasks: Collection<int, Task>, collapsed: bool, tone: string}>
     */
    #[Computed]
    public function groups(): SupportCollection
    {
        $endOfWeek = today()->addDays(7);

        $groups = [
            'overdue' => ['label' => 'متأخرة', 'icon' => 'alert', 'tone' => 'text-rose-600 dark:text-rose-400', 'collapsed' => false],
            'today' => ['label' => 'اليوم', 'icon' => 'sun', 'tone' => 'text-fg-muted', 'collapsed' => false],
            'week' => ['label' => 'خلال الأسبوع', 'icon' => 'calendar', 'tone' => 'text-fg-muted', 'collapsed' => false],
            'later' => ['label' => 'لاحقاً', 'icon' => 'clock', 'tone' => 'text-fg-muted', 'collapsed' => true],
            'none' => ['label' => 'بدون تاريخ', 'icon' => 'calendar', 'tone' => 'text-fg-muted', 'collapsed' => true],
        ];

        $buckets = $this->tasks->groupBy(fn (Task $task): string => match (true) {
            $task->due_date === null => 'none',
            $task->due_date->isBefore(today()) => 'overdue',
            $task->due_date->isToday() => 'today',
            $task->due_date->lte($endOfWeek) => 'week',
            default => 'later',
        });

        return collect($groups)->map(fn (array $group, string $key): array => [
            ...$group,
            'tasks' => $buckets->get($key, new Collection),
        ]);
    }

    public function toggleComplete(int $taskId): void
    {
        $task = Task::with('project')->findOrFail($taskId);
        $this->authorize('updateTasks', $task->project);

        $result = (new TaskWorkflow(Auth::user()))->toggleComplete($task);

        if ($result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'المهمة انتقلت للمراجعة وبيوصل إشعار لمالك المشروع');
        } else {
            $this->dispatch('toast', message: 'أحسنت، المهمة انتهت');
        }

        $this->refreshTasks();
    }
}
