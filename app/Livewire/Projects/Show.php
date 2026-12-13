<?php

namespace App\Livewire\Projects;

use App\Enums\Color;
use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Section;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use App\Support\Positions;
use App\Support\SprintPlanner;
use App\Support\TaskWorkflow;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * The project page. The same tasks are shown three ways:
 * - List: grouped by section (the project's phases or parts).
 * - Board: columns by status (new, in progress, review, done), each card tagged with its section.
 * - Calendar: by due date, as a month or a week. Dragging a task to another day changes its date.
 */
class Show extends Component
{
    /** @var array<int, string> */
    public const VIEWS = ['list', 'board', 'calendar'];

    public Project $project;

    #[Url]
    public string $view = '';

    /** Filter by assignee: '' for everyone, 'me', or a user id. */
    #[Url(as: 'assignee', except: '')]
    public string $assignee = '';

    /** Board and calendar: show one section. */
    #[Url(as: 'section', except: '')]
    public string $sectionFilter = '';

    #[Url(as: 'done', except: false)]
    public bool $showDone = false;

    /** Board only: the done column shows the latest few unless expanded. */
    public bool $showAllDone = false;

    /** Show only tasks in the active sprint (all views). */
    #[Url(as: 'sprint', except: false)]
    public bool $currentSprintOnly = false;

    /** Calendar: 'month' or 'week'. */
    #[Url(as: 'mode', except: 'month')]
    public string $calendarMode = 'month';

    /** Calendar: any day inside the shown month or week (Y-m-d). Empty means today. */
    #[Url(as: 'date', except: '')]
    public string $calendarDate = '';

    /**
     * Quick-add inputs keyed by "section-{id}" in the list, "status-{value}" in the board or "date-{Y-m-d}" in the calendar.
     *
     * @var array<string, string>
     */
    public array $quickAdd = [];

    public string $newSectionName = '';

    public function mount(Project $project): void
    {
        $this->authorize('view', $project);

        $this->project = $project;

        if (! in_array($this->view, self::VIEWS, true)) {
            $savedView = $project->members()->whereKey(Auth::id())->first()?->pivot->view;
            $this->view = in_array($savedView, self::VIEWS, true) ? $savedView : $project->default_view;
        }

        if (! in_array($this->calendarMode, ['month', 'week'], true)) {
            $this->calendarMode = 'month';
        }

        if (request()->query('mode') === null && in_array(session('calendar_mode'), ['month', 'week'], true)) {
            $this->calendarMode = session('calendar_mode');
        }
    }

    /**
     * Keep the mode valid even when the browser sets it directly.
     */
    public function updatedCalendarMode(string $value): void
    {
        $this->setCalendarMode($value);
    }

    /**
     * Remember each member's last view of this project.
     */
    public function updatedView(string $value): void
    {
        if (! in_array($value, self::VIEWS, true)) {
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
        unset($this->sections, $this->tasks, $this->calendarTasks, $this->undatedTasks);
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
            ->with(['assignees', 'section', 'sprint'])
            ->tap($this->applySprintFilter(...))
            ->withCount(['subtasks', 'comments', 'attachments', 'subtasks as done_subtasks_count' => fn (Builder $query) => $query->where('is_done', true)])
            ->when($this->assignee !== '', function (Builder $query): void {
                $userId = $this->assignee === 'me' ? Auth::id() : (int) $this->assignee;
                $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($userId));
            })
            ->when($this->view === 'list' && ! $this->showDone, fn (Builder $query) => $query->where('status', '!=', TaskStatus::Done))
            ->when($this->view === 'board' && $this->sectionFilter !== '', fn (Builder $query) => $query->where('section_id', (int) $this->sectionFilter))
            ->get();
    }

    /**
     * The day the calendar is centred on.
     */
    #[Computed]
    public function anchorDate(): CarbonImmutable
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $this->calendarDate, $parts) && checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return CarbonImmutable::create((int) $parts[1], (int) $parts[2], (int) $parts[3]);
        }

        return CarbonImmutable::today();
    }

    /**
     * Every day shown: whole weeks (Sunday to Saturday) covering the month, or one week.
     *
     * @return array<int, CarbonImmutable>
     */
    #[Computed]
    public function calendarDays(): array
    {
        $anchor = $this->anchorDate;

        [$start, $end] = $this->calendarMode === 'week'
            ? [$anchor->startOfWeek(CarbonInterface::SUNDAY), $anchor->endOfWeek(CarbonInterface::SATURDAY)]
            : [$anchor->startOfMonth()->startOfWeek(CarbonInterface::SUNDAY), $anchor->endOfMonth()->endOfWeek(CarbonInterface::SATURDAY)];

        $days = [];

        for ($day = $start->startOfDay(); $day->lte($end); $day = $day->addDay()) {
            $days[] = $day;
        }

        return $days;
    }

    /**
     * Title above the calendar, like "ديسمبر 2026", "6 – 12 ديسمبر 2026" or "27 ديسمبر 2026 – 2 يناير 2027".
     */
    #[Computed]
    public function calendarTitle(): string
    {
        if ($this->calendarMode !== 'week') {
            return $this->anchorDate->translatedFormat('F Y');
        }

        $first = $this->calendarDays[0];
        $last = $this->calendarDays[6];

        return match (true) {
            $first->year !== $last->year => $first->translatedFormat('j F Y').' – '.$last->translatedFormat('j F Y'),
            $first->month !== $last->month => $first->translatedFormat('j F').' – '.$last->translatedFormat('j F Y'),
            default => $first->format('j').' – '.$last->translatedFormat('j F Y'),
        };
    }

    /**
     * Tasks due inside the shown days, done ones included (shown faded), grouped by date.
     *
     * @return \Illuminate\Support\Collection<string, Collection<int, Task>>
     */
    #[Computed]
    public function calendarTasks(): \Illuminate\Support\Collection
    {
        $days = $this->calendarDays;

        return $this->filteredCalendarQuery()
            ->whereDate('due_date', '>=', $days[0])
            ->whereDate('due_date', '<=', end($days))
            ->orderByRaw("case when status = 'done' then 1 else 0 end")
            ->orderByRaw("case priority when 'high' then 0 when 'medium' then 1 else 2 end")
            ->orderBy('id')
            ->get()
            ->groupBy(fn (Task $task): string => $task->due_date->toDateString());
    }

    /**
     * Open tasks without a date, to drag onto a day.
     *
     * @return Collection<int, Task>
     */
    #[Computed]
    public function undatedTasks(): Collection
    {
        return $this->filteredCalendarQuery()
            ->whereNull('due_date')
            ->where('status', '!=', TaskStatus::Done)
            ->orderBy('section_position')
            ->get();
    }

    public function setCalendarMode(string $mode): void
    {
        $this->calendarMode = in_array($mode, ['month', 'week'], true) ? $mode : 'month';
        session(['calendar_mode' => $this->calendarMode]);
        unset($this->calendarDays, $this->calendarTitle, $this->calendarTasks);
    }

    /**
     * Move the calendar one month or one week back (-1) or forward (1).
     */
    public function shiftCalendar(int $direction): void
    {
        $direction = $direction < 0 ? -1 : 1;
        $anchor = $this->anchorDate;

        $this->calendarDate = ($this->calendarMode === 'week' ? $anchor->addWeeks($direction) : $anchor->startOfMonth()->addMonths($direction))->toDateString();
        $this->forgetCalendar();
    }

    public function calendarToday(): void
    {
        $this->calendarDate = '';
        $this->forgetCalendar();
    }

    /**
     * Open the week that contains a day (from "+N more" in the month view).
     */
    public function showWeekOf(string $date): void
    {
        $this->calendarMode = 'week';
        $this->calendarDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
        $this->forgetCalendar();
    }

    /**
     * Calendar drag and drop: a task was dropped on a day, or on "no date" ("none").
     */
    public function moveToDate(int|string $taskId, int $position, string $date): void
    {
        $task = $this->findTask((int) $taskId);
        $newDate = $date === 'none' ? null : $date;

        if ($newDate !== null) {
            validator(['date' => $newDate], ['date' => ['date_format:Y-m-d']])->validate();
        }

        if ($task->due_date?->toDateString() !== $newDate) {
            $task->update(['due_date' => $newDate]);
            $task->logActivity(Auth::user(), $newDate ? 'نقل التاريخ إلى '.$task->due_date->translatedFormat('j F') : 'شال التاريخ');
        }

        $this->refreshTasks();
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
    public function activeSprint(): ?Sprint
    {
        return Sprint::active();
    }

    /**
     * The sprint the "plan" button opens: the active one, or the next planned one.
     */
    #[Computed]
    public function sprintToPlan(): ?Sprint
    {
        if (! Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update)) {
            return null;
        }

        return $this->activeSprint ?? Sprint::open()->orderBy('starts_on')->first();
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

        if (! preg_match('/^(section|status|date)-([a-z0-9_-]+)$/', $key, $parts)) {
            abort(422);
        }

        [, $type, $value] = $parts;

        if ($type === 'date') {
            validator(['date' => $value], ['date' => ['date_format:Y-m-d']])->validate();
        }

        $section = $type === 'section'
            ? $this->project->sections()->findOrFail((int) $value)
            : ($this->sectionFilter !== '' ? $this->project->sections()->find((int) $this->sectionFilter) : null);

        $status = $type === 'status' ? (TaskStatus::tryFrom($value) ?? TaskStatus::New) : TaskStatus::New;
        $assignees = $this->assignee === 'me' ? [Auth::id()] : [];

        $task = $this->workflow()->create($this->project, mb_substr($title, 0, 255), $section, $status, $assignees, $type === 'date' ? $value : null);

        if ($this->currentSprintOnly && $this->activeSprint) {
            if (Auth::user()->hasPermission(Module::Sprints, PermissionAction::Update)) {
                (new SprintPlanner(Auth::user()))->add($this->activeSprint, collect([$task->load('project')]));
            } else {
                $this->dispatch('toast', message: 'انضافت المهمة، بس ما تظهر هنا لأنها برا '.$this->activeSprint->name);
            }
        }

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

    /**
     * Calendar tasks with the same filters as the other views.
     *
     * @return HasMany<Task, Project>
     */
    private function filteredCalendarQuery(): HasMany
    {
        return $this->project->tasks()
            ->with(['assignees', 'section', 'sprint'])
            ->tap($this->applySprintFilter(...))
            ->when($this->assignee !== '', function (Builder $query): void {
                $userId = $this->assignee === 'me' ? Auth::id() : (int) $this->assignee;
                $query->whereHas('assignees', fn (Builder $assignees) => $assignees->whereKey($userId));
            })
            ->when($this->sectionFilter !== '', fn (Builder $query) => $query->where('section_id', (int) $this->sectionFilter));
    }

    /**
     * Narrow a task query to the active sprint when that filter is on.
     *
     * @param  Builder<Task>|HasMany<Task, Project>  $query
     */
    private function applySprintFilter($query): void
    {
        if ($this->currentSprintOnly && $this->activeSprint) {
            $query->where('sprint_id', $this->activeSprint->id);
        }
    }

    private function forgetCalendar(): void
    {
        unset($this->anchorDate, $this->calendarDays, $this->calendarTitle, $this->calendarTasks);
    }

    private function workflow(): TaskWorkflow
    {
        return new TaskWorkflow(Auth::user());
    }
}
