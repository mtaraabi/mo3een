<?php

namespace App\Livewire\Sprints;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use App\Support\SprintPlanner;
use App\Support\TaskWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * One sprint: progress, a status board, tasks per person, and the start/close actions.
 * Tasks from projects the viewer cannot see are counted but never shown.
 */
class Show extends Component
{
    public Sprint $sprint;

    #[Url(as: 'tab', except: 'board')]
    public string $tab = 'board';

    public bool $showEdit = false;

    public bool $showClose = false;

    public string $name = '';

    public string $goal = '';

    public string $startsOn = '';

    public string $endsOn = '';

    /** Close form: 'next' (an existing open sprint), 'new' (create one) or 'none'. */
    public string $closeTarget = 'new';

    public string $nextSprintId = '';

    public string $newSprintName = '';

    public function mount(Sprint $sprint): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Sprints, PermissionAction::View), 403);

        $this->sprint = $sprint;

        if (! in_array($this->tab, ['board', 'people'], true)) {
            $this->tab = 'board';
        }
    }

    #[On('task-updated')]
    public function refreshTasks(): void
    {
        unset($this->tasks, $this->hiddenCount);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update);
    }

    #[Computed]
    public function canDelete(): bool
    {
        return Auth::user()->hasPermission(Module::Sprints, PermissionAction::Delete);
    }

    /**
     * Sprint tasks in projects the viewer can see.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function tasks(): Collection
    {
        return $this->sprint->tasks()
            ->whereHas('project', fn (Builder $query) => $query->visibleTo(Auth::user()))
            ->with(['project.members', 'assignees', 'section'])
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Tasks in this sprint that sit in private projects the viewer is not part of.
     */
    #[Computed]
    public function hiddenCount(): int
    {
        return $this->sprint->tasks()->count() - $this->tasks->count();
    }

    /**
     * Which visible projects the viewer may change tasks in (for drag and drop on the board).
     *
     * @return SupportCollection<int, bool>
     */
    #[Computed]
    public function editableProjects(): SupportCollection
    {
        return $this->tasks->pluck('project')->unique('id')
            ->mapWithKeys(fn (Project $project): array => [$project->id => Auth::user()->can('updateTasks', $project)]);
    }

    /**
     * Tasks grouped by their responsible person ("بدون مكلف" last).
     *
     * @return SupportCollection<int, array{user: ?User, tasks: Collection<int, Task>, done: int}>
     */
    #[Computed]
    public function people(): SupportCollection
    {
        return $this->tasks
            ->groupBy(fn (Task $task): int => $task->responsible()?->id ?? 0)
            ->map(fn (Collection $tasks): array => [
                'user' => $tasks->first()->responsible(),
                'tasks' => $tasks,
                'done' => $tasks->filter->isDone()->count(),
            ])
            ->sortBy(fn (array $person): string => $person['user'] ? '0'.$person['user']->name : '1')
            ->values();
    }

    /**
     * @return Collection<int, Sprint>
     */
    #[Computed]
    public function otherOpenSprints(): Collection
    {
        return Sprint::open()->whereKeyNot($this->sprint->id)->orderBy('starts_on')->get();
    }

    public function start(): void
    {
        $this->ensureCanManage();

        if (! $this->planner()->start($this->sprint)) {
            $this->dispatch('toast', message: 'فيه Sprint نشط ثاني. أنهِه أول قبل ما تبدأ هذا.');

            return;
        }

        session()->flash('toast', 'بدأ '.$this->sprint->name);

        $this->redirectRoute('sprints.show', $this->sprint, navigate: true);
    }

    public function openEdit(): void
    {
        $this->ensureCanManage();

        $this->resetValidation();
        $this->name = $this->sprint->name;
        $this->goal = (string) $this->sprint->goal;
        $this->startsOn = $this->sprint->starts_on->toDateString();
        $this->endsOn = $this->sprint->ends_on->toDateString();
        $this->showEdit = true;
    }

    public function saveEdit(): void
    {
        $this->ensureCanManage();
        abort_unless($this->sprint->isOpen(), 422);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'goal' => ['nullable', 'string', 'max:1000'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn'],
        ], [
            'endsOn.after_or_equal' => 'تاريخ النهاية لازم يكون بعد تاريخ البداية أو نفسه.',
        ], [
            'name' => 'الاسم',
            'startsOn' => 'تاريخ البداية',
            'endsOn' => 'تاريخ النهاية',
        ]);

        $this->sprint->update([
            'name' => $validated['name'],
            'goal' => $validated['goal'] ?: null,
            'starts_on' => $validated['startsOn'],
            'ends_on' => $validated['endsOn'],
        ]);

        $this->showEdit = false;
        $this->dispatch('toast', message: 'تم الحفظ');
    }

    public function openClose(): void
    {
        $this->ensureCanManage();

        $next = $this->otherOpenSprints->first();
        $this->closeTarget = $next ? 'next' : 'new';
        $this->nextSprintId = (string) ($next?->id ?? '');
        $this->newSprintName = 'Sprint '.$this->sprint->ends_on->toImmutable()->addDay()->translatedFormat('F');
        $this->showClose = true;
    }

    public function close(): void
    {
        $this->ensureCanManage();
        abort_unless($this->sprint->isOpen(), 422);

        $hasUnfinished = $this->sprint->tasks()->where('status', '!=', TaskStatus::Done)->exists();
        $target = $hasUnfinished ? $this->closeTarget : 'none';

        if ($target === 'next') {
            $next = Sprint::open()->whereKeyNot($this->sprint->id)->find((int) $this->nextSprintId);

            if ($next === null) {
                $this->addError('nextSprintId', 'اختر Sprint من القائمة.');

                return;
            }
        } else {
            $next = $target === 'new' ? $this->createFollowingSprint() : null;
        }

        $summary = $this->planner()->close($this->sprint, $next);

        session()->flash('toast', 'انتهى الـ Sprint: خلص '.$summary['done'].' من '.$summary['total']);

        $this->redirectRoute('sprints.show', $next ?? $this->sprint, navigate: true);
    }

    /**
     * Board drag and drop: a card moved to another status column.
     */
    public function moveToStatus(int|string $taskId, int $position, string $status): void
    {
        $task = $this->sprint->tasks()->with('project')->findOrFail((int) $taskId);
        $this->authorize('updateTasks', $task->project);

        $wanted = TaskStatus::tryFrom($status) ?? abort(422);
        $result = (new TaskWorkflow(Auth::user()))->changeStatus($task, $wanted);

        if ($wanted === TaskStatus::Done && $result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'هذا المشروع يحتاج مراجعة، فالمهمة انتقلت لـ"مراجعة"');
        }

        $this->refreshTasks();
    }

    public function removeTask(int $taskId): void
    {
        $this->ensureCanManage();

        $task = $this->sprint->tasks()->with(['project', 'sprint'])->findOrFail($taskId);
        $this->planner()->remove($task);
        $this->refreshTasks();
    }

    public function delete(): void
    {
        abort_unless($this->canDelete, 403);
        abort_if($this->sprint->status === SprintStatus::Closed, 422);

        $this->sprint->delete();
        $this->redirectRoute('sprints.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.sprints.show')->title($this->sprint->name);
    }

    /**
     * A new sprint right after this one (or from today, if this one ended a while ago), with the same length.
     */
    private function createFollowingSprint(): Sprint
    {
        $name = trim($this->newSprintName);
        validator(['newSprintName' => $name], ['newSprintName' => ['required', 'string', 'max:80']], [], ['newSprintName' => 'اسم الـ Sprint الجديد'])->validate();

        $length = (int) $this->sprint->starts_on->diffInDays($this->sprint->ends_on);
        $start = $this->sprint->ends_on->toImmutable()->addDay()->max(today()->toImmutable());

        return Sprint::create([
            'name' => $name,
            'starts_on' => $start,
            'ends_on' => $start->addDays($length),
            'status' => SprintStatus::Planned,
            'created_by' => Auth::id(),
        ]);
    }

    private function ensureCanManage(): void
    {
        abort_unless($this->canManage, 403);
    }

    private function planner(): SprintPlanner
    {
        return new SprintPlanner(Auth::user());
    }
}
