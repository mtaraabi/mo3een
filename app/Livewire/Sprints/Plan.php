<?php

namespace App\Livewire\Sprints;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use App\Support\SprintPlanner;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Sprint planning: open tasks from every project the planner may change, grouped by project,
 * on one side; the sprint on the other. Adding shows which due dates will change before applying.
 */
class Plan extends Component
{
    /** Shown at most, to keep the page quick. Filters narrow it down. */
    public const CANDIDATE_LIMIT = 300;

    public Sprint $sprint;

    /** @var array<int, int|string> Projects to show; empty means all. */
    #[Url(as: 'projects')]
    public array $projectIds = [];

    #[Url(as: 'assignee', except: '')]
    public string $assignee = '';

    /** '', 'overdue', 'undated' or 'outside' (date outside the sprint). */
    #[Url(as: 'only', except: '')]
    public string $only = '';

    public string $search = '';

    /** @var array<int, int|string> */
    public array $selected = [];

    public bool $showPreview = false;

    /** One planner per request, so the plannable projects are worked out once. */
    private ?SprintPlanner $planner = null;

    public function mount(Sprint $sprint): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update), 403);
        abort_unless($sprint->isOpen(), 404);

        $this->sprint = $sprint;
        $this->projectIds = $this->cleanIds($this->projectIds);
    }

    /**
     * Picks are kept when the filter changes, so tasks can be chosen from several projects in turn.
     */
    public function updatedProjectIds(): void
    {
        $this->projectIds = $this->cleanIds($this->projectIds);
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::whereKey($this->planner()->plannableProjectIds())->orderBy('name')->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function people(): Collection
    {
        return User::active()
            ->whereHas('projects', fn (Builder $query) => $query->whereKey($this->projects->modelKeys()))
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    #[Computed]
    public function candidates(): Collection
    {
        return $this->candidatesQuery()
            ->with(['project', 'assignees', 'section'])
            ->orderBy('project_id')
            ->orderBy('section_position')
            ->limit(self::CANDIDATE_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, Task>
     */
    #[Computed]
    public function sprintTasks(): Collection
    {
        return $this->sprint->tasks()
            ->whereHas('project', fn (Builder $query) => $query->visibleTo(Auth::user()))
            ->with(['project', 'assignees'])
            ->orderBy('due_date')
            ->get();
    }

    /**
     * Open sprint tasks per responsible person, to spot overload while planning.
     *
     * @return SupportCollection<int, array{user: ?User, open: int}>
     */
    #[Computed]
    public function workload(): SupportCollection
    {
        return $this->sprintTasks
            ->reject->isDone()
            ->groupBy(fn (Task $task): int => $task->responsible()?->id ?? 0)
            ->map(fn (Collection $tasks): array => ['user' => $tasks->first()->responsible(), 'open' => $tasks->count()])
            ->sortByDesc('open')
            ->values();
    }

    /**
     * What adding the selected tasks will do to their dates.
     *
     * @return SupportCollection<int, array{task: Task, from: ?string, to: string, changes: bool}>
     */
    #[Computed]
    public function preview(): SupportCollection
    {
        $tasks = $this->planner()->candidatesQuery($this->sprint)
            ->whereKey($this->cleanIds($this->selected))
            ->with('project')
            ->get();

        return SprintPlanner::preview($this->sprint, $tasks);
    }

    public function selectProject(int $projectId): void
    {
        $ids = $this->candidates->where('project_id', $projectId)->modelKeys();
        $current = $this->cleanIds($this->selected);
        $allSelected = array_diff($ids, $current) === [];

        $this->selected = $allSelected ? array_values(array_diff($current, $ids)) : array_values(array_unique([...$current, ...$ids]));
    }

    /**
     * The "+" next to one task: add it now when its date stays, otherwise show the preview.
     */
    public function addOne(int $taskId): void
    {
        $this->ensureCanPlan();
        $this->selected = [$taskId];

        if ($this->preview->isEmpty()) {
            abort(404);
        }

        if ($this->preview->first()['changes']) {
            $this->showPreview = true;

            return;
        }

        $this->confirmAdd();
    }

    public function reviewSelected(): void
    {
        if ($this->cleanIds($this->selected) === []) {
            $this->dispatch('toast', message: 'اختر مهمة وحدة على الأقل');

            return;
        }

        unset($this->preview);
        $this->showPreview = true;
    }

    public function confirmAdd(): void
    {
        $this->ensureCanPlan();
        $tasks = $this->preview->pluck('task');

        if ($tasks->isEmpty()) {
            $this->showPreview = false;

            return;
        }

        $count = $this->planner()->add($this->sprint, $tasks);
        $changed = $this->preview->where('changes', true)->count();

        $this->reset('selected', 'showPreview');
        $this->forgetLists();
        $this->dispatch('toast', message: "انضافت {$count} مهمة".($changed > 0 ? "، وتغير تاريخ {$changed}" : ''));
    }

    public function removeFromSprint(int $taskId): void
    {
        $this->ensureCanPlan();
        $task = $this->sprint->tasks()->with(['project', 'sprint'])->findOrFail($taskId);

        $this->planner()->remove($task);
        $this->forgetLists();
    }

    public function render(): View
    {
        return view('livewire.sprints.plan')->title('تخطيط '.$this->sprint->name);
    }

    /**
     * @return Builder<Task>
     */
    private function candidatesQuery(): Builder
    {
        $sprint = $this->sprint;

        return $this->planner()->candidatesQuery($sprint)
            ->when($this->projectIds !== [], fn (Builder $query) => $query->whereIn('project_id', $this->projectIds))
            ->when($this->assignee !== '', fn (Builder $query) => $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey((int) $this->assignee)))
            ->when($this->only === 'overdue', fn (Builder $query) => $query->whereDate('due_date', '<', today()))
            ->when($this->only === 'undated', fn (Builder $query) => $query->whereNull('due_date'))
            ->when($this->only === 'outside', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                ->whereNull('due_date')
                ->orWhereDate('due_date', '<', $sprint->starts_on)
                ->orWhereDate('due_date', '>', $sprint->ends_on)))
            ->when(trim($this->search) !== '', fn (Builder $query) => $query->where('title', 'like', '%'.trim($this->search).'%'));
    }

    /**
     * The page may stay open for a while: check the permission and that the sprint is still open.
     */
    private function ensureCanPlan(): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update), 403);

        $this->sprint->refresh();
        abort_unless($this->sprint->isOpen(), 422);
    }

    private function forgetLists(): void
    {
        unset($this->candidates, $this->sprintTasks, $this->workload, $this->preview);
    }

    /**
     * @param  array<int, mixed>  $ids
     * @return array<int, int>
     */
    private function cleanIds(array $ids): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $ids))));
    }

    private function planner(): SprintPlanner
    {
        return $this->planner ??= new SprintPlanner(Auth::user());
    }
}
