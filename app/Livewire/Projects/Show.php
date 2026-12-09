<?php

namespace App\Livewire\Projects;

use App\Enums\Color;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Section;
use App\Models\Task;
use App\Models\User;
use App\Support\Positions;
use App\Support\TaskWorkflow;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The project page. The same tasks are shown two ways:
 * - List: grouped by section (the project's phases or parts).
 * - Board: columns by status (new, in progress, review, done), each card tagged with its section.
 */
class Show extends Component
{
    public Project $project;

    #[Url]
    public string $view = '';

    /** Filter by assignee: '' for everyone, 'me', or a user id. */
    #[Url(as: 'assignee', except: '')]
    public string $assignee = '';

    /** Board only: show one section. */
    #[Url(as: 'section', except: '')]
    public string $sectionFilter = '';

    #[Url(as: 'done', except: false)]
    public bool $showDone = false;

    /** Board only: the done column shows the latest few unless expanded. */
    public bool $showAllDone = false;

    /**
     * Quick-add inputs keyed by "section-{id}" in the list or "status-{value}" in the board.
     *
     * @var array<string, string>
     */
    public array $quickAdd = [];

    public string $newSectionName = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);

        $this->project = $project;

        if (! in_array($this->view, ['list', 'board'], true)) {
            $savedView = $project->members()->whereKey(Auth::id())->first()?->pivot->view;
            $this->view = $savedView ?: $project->default_view;
        }
    }

    /**
     * Remember each member's last view of this project.
     */
    public function updatedView(string $value): void
    {
        if (! in_array($value, ['list', 'board'], true)) {
            $this->view = 'list';

            return;
        }

        if ($this->project->roleFor(Auth::user()) !== null) {
            $this->project->members()->updateExistingPivot(Auth::id(), ['view' => $value]);
        }
    }

    #[On('task-updated')]
    public function refreshTasks(): void
    {
        unset($this->sections, $this->tasks);
    }

    /**
     * @return Collection<int, Section>
     */
    #[Computed]
    public function sections(): Collection
    {
        return $this->project->sections()->get();
    }

    /**
     * Visible tasks after filters, with what the rows and cards need.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function tasks(): Collection
    {
        return $this->project->tasks()
            ->with(['assignees', 'section'])
            ->withCount(['subtasks', 'comments', 'subtasks as done_subtasks_count' => fn (Builder $query) => $query->where('is_done', true)])
            ->when($this->assignee !== '', function (Builder $query): void {
                $userId = $this->assignee === 'me' ? Auth::id() : (int) $this->assignee;
                $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($userId));
            })
            ->when($this->view === 'list' && ! $this->showDone, fn (Builder $query) => $query->where('status', '!=', TaskStatus::Done))
            ->when($this->view === 'board' && $this->sectionFilter !== '', fn (Builder $query) => $query->where('section_id', (int) $this->sectionFilter))
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->project->members()->active()->orderBy('name')->get();
    }

    #[Computed]
    public function canCreate(): bool
    {
        return Auth::user()->can('createTasks', $this->project);
    }

    #[Computed]
    public function canUpdate(): bool
    {
        return Auth::user()->can('updateTasks', $this->project);
    }

    #[Computed]
    public function canManage(): bool
    {
        return Auth::user()->can('update', $this->project);
    }

    public function addTask(string $key): void
    {
        $this->authorize('createTasks', $this->project);

        $title = trim($this->quickAdd[$key] ?? '');

        if ($title === '') {
            return;
        }

        if (! preg_match('/^(section|status)-([a-z0-9_]+)$/', $key, $parts)) {
            abort(422);
        }

        [, $type, $value] = $parts;

        $section = $type === 'section'
            ? $this->project->sections()->findOrFail((int) $value)
            : ($this->sectionFilter !== '' ? $this->project->sections()->find((int) $this->sectionFilter) : null);

        $status = $type === 'status' ? (TaskStatus::tryFrom($value) ?? TaskStatus::New) : TaskStatus::New;
        $assignees = $this->assignee === 'me' ? [Auth::id()] : [];

        $this->workflow()->create($this->project, mb_substr($title, 0, 255), $section, $status, $assignees);

        $this->quickAdd[$key] = '';
        $this->refreshTasks();
    }

    public function toggleComplete(int $taskId): void
    {
        $task = $this->findTask($taskId);
        $result = $this->workflow()->toggleComplete($task);

        if ($result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'المهمة انتقلت للمراجعة وبيوصل إشعار لمالك المشروع');
        }

        $this->refreshTasks();
    }

    public function setStatus(int $taskId, string $status): void
    {
        $task = $this->findTask($taskId);
        $wanted = TaskStatus::tryFrom($status) ?? abort(422);
        $result = $this->workflow()->changeStatus($task, $wanted);

        if ($wanted === TaskStatus::Done && $result === TaskStatus::Review) {
            $this->dispatch('toast', message: 'هذا المشروع يحتاج مراجعة، فالمهمة انتقلت لـ"مراجعة"');
        }

        $this->refreshTasks();
    }

    public function setPriority(int $taskId, string $priority): void
    {
        $task = $this->findTask($taskId);
        $task->update(['priority' => TaskPriority::tryFrom($priority) ?? abort(422)]);
        $task->logActivity(Auth::user(), 'غيّر الأولوية إلى '.$task->priority->label());
        $this->refreshTasks();
    }

    public function setDueDate(int $taskId, ?string $date): void
    {
        $task = $this->findTask($taskId);
        $date = $date ?: null;

        validator(['date' => $date], ['date' => ['nullable', 'date']])->validate();

        $task->update(['due_date' => $date]);
        $task->logActivity(Auth::user(), $date ? 'حدد التاريخ '.$task->due_date->translatedFormat('j F') : 'شال التاريخ');
        $this->refreshTasks();
    }

    public function toggleAssignee(int $taskId, int $userId): void
    {
        $task = $this->findTask($taskId);
        abort_unless($this->members->contains('id', $userId), 422);

        $this->workflow()->toggleAssignee($task, $userId);
        $this->refreshTasks();
    }

    /**
     * List view: a row was dropped into a section at a position.
     */
    public function sortInSection(int|string $taskId, int $position, int|string $sectionId): void
    {
        $task = $this->findTask((int) $taskId);
        $section = $this->project->sections()->findOrFail((int) $sectionId);

        if ($task->section_id !== $section->id) {
            $task->update(['section_id' => $section->id]);
            $task->logActivity(Auth::user(), 'نقل المهمة إلى قسم '.$section->name);
        }

        Positions::place($task, $this->visibleGroup()->where('section_id', $section->id), 'section_position', $position);
        $this->refreshTasks();
    }

    /**
     * Board view: a card was dropped into a status column at a position.
     */
    public function sortInStatus(int|string $taskId, int $position, string $status): void
    {
        $task = $this->findTask((int) $taskId);
        $result = $this->workflow()->changeStatus($task, TaskStatus::tryFrom($status) ?? abort(422));

        if ($result->value !== $status) {
            $this->dispatch('toast', message: 'هذا المشروع يحتاج مراجعة، فالمهمة انتقلت لـ"مراجعة"');
            $this->refreshTasks();

            return;
        }

        Positions::place($task, $this->visibleGroup()->where('status', $result), 'status_position', $position);
        $this->refreshTasks();
    }

    public function addSection(): void
    {
        $this->authorize('update', $this->project);

        $name = trim($this->newSectionName);

        if ($name === '') {
            return;
        }

        $colors = Color::cases();

        $this->project->sections()->create([
            'name' => mb_substr($name, 0, 80),
            'color' => $colors[$this->sections->count() % (count($colors) - 1)],
            'position' => (int) $this->project->sections()->max('position') + 1,
        ]);

        $this->newSectionName = '';
        $this->refreshTasks();
    }

    public function renameSection(int $sectionId, string $name): void
    {
        $this->authorize('update', $this->project);

        $name = trim($name);

        if ($name !== '') {
            $this->project->sections()->whereKey($sectionId)->update(['name' => mb_substr($name, 0, 80)]);
        }

        $this->refreshTasks();
    }

    public function setSectionColor(int $sectionId, string $color): void
    {
        $this->authorize('update', $this->project);

        $this->project->sections()->whereKey($sectionId)->update(['color' => Color::tryFrom($color) ?? abort(422)]);
        $this->refreshTasks();
    }

    /**
     * Delete a section and move its tasks to the first remaining section.
     */
    public function deleteSection(int $sectionId): void
    {
        $this->authorize('update', $this->project);

        if ($this->sections->count() <= 1) {
            $this->dispatch('toast', message: 'لازم يبقى قسم واحد على الأقل');

            return;
        }

        $section = $this->project->sections()->findOrFail($sectionId);
        $target = $this->project->sections()->whereKeyNot($sectionId)->first();

        $offset = (int) $target->tasks()->max('section_position') + 1;
        $section->tasks()->each(fn (Task $task, int $index) => $task->update(['section_id' => $target->id, 'section_position' => $offset + $index]));
        $section->delete();

        $this->refreshTasks();
    }

    /**
     * Move a section one step up (-1) or down (1).
     */
    public function moveSection(int $sectionId, int $direction): void
    {
        $index = $this->sections->search(fn (Section $section): bool => $section->id === $sectionId);

        if ($index !== false) {
            $this->sortSections($sectionId, max(0, $index + $direction));
        }
    }

    public function sortSections(int|string $sectionId, int $position): void
    {
        $this->authorize('update', $this->project);

        $ids = $this->project->sections()->whereKeyNot((int) $sectionId)->pluck('id')->all();
        array_splice($ids, max(0, min($position, count($ids))), 0, [(int) $sectionId]);

        foreach ($ids as $index => $id) {
            Section::whereKey($id)->update(['position' => $index]);
        }

        $this->refreshTasks();
    }

    public function render(): View
    {
        return view('livewire.projects.show')->title($this->project->name);
    }

    private function findTask(int $taskId): Task
    {
        $this->authorize('updateTasks', $this->project);

        return $this->project->tasks()->findOrFail($taskId);
    }

    /**
     * The tasks currently shown, so a drop position matches what the user sees.
     *
     * @return Builder<Task>
     */
    private function visibleGroup(): Builder
    {
        return $this->project->tasks()->getQuery()->whereKey($this->tasks->modelKeys());
    }

    private function workflow(): TaskWorkflow
    {
        return new TaskWorkflow(Auth::user());
    }
}
