<?php

namespace App\Support;

use App\Enums\SprintStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Sprint rules in one place.
 *
 * When a task joins a sprint its due date follows one rule: a date inside the sprint stays as it is;
 * a missing date, an old date or a date after the sprint becomes the sprint's last day. The previous
 * date is written to the task's activity log so nothing is lost.
 */
class SprintPlanner
{
    /** @var Collection<int, int>|null */
    private ?Collection $plannableProjectIds = null;

    public function __construct(private User $actor) {}

    /**
     * The due date a task gets when it joins the sprint.
     */
    public static function dueDateFor(Sprint $sprint, ?CarbonInterface $currentDueDate): string
    {
        if ($currentDueDate !== null && $sprint->covers($currentDueDate)) {
            return $currentDueDate->toDateString();
        }

        return $sprint->ends_on->toDateString();
    }

    /**
     * What adding these tasks would do to their dates, shown before confirming.
     *
     * @param  Collection<int, Task>  $tasks
     * @return Collection<int, array{task: Task, from: ?string, to: string, changes: bool}>
     */
    public static function preview(Sprint $sprint, Collection $tasks): Collection
    {
        return $tasks->map(function (Task $task) use ($sprint): array {
            $from = $task->due_date?->toDateString();
            $to = self::dueDateFor($sprint, $task->due_date);

            return ['task' => $task, 'from' => $from, 'to' => $to, 'changes' => $from !== $to];
        })->values();
    }

    /**
     * IDs of projects where the actor may change tasks, so they may plan them into a sprint.
     *
     * @return Collection<int, int>
     */
    public function plannableProjectIds(): Collection
    {
        return $this->plannableProjectIds ??= Project::query()
            ->visibleTo($this->actor)
            ->whereNull('archived_at')
            ->with('members')
            ->get()
            ->filter(fn (Project $project): bool => Gate::forUser($this->actor)->allows('updateTasks', $project))
            ->pluck('id');
    }

    /**
     * Open tasks the actor may add to the sprint: not finished, not already in another open sprint.
     *
     * @return Builder<Task>
     */
    public function candidatesQuery(Sprint $sprint): Builder
    {
        return Task::query()
            ->open()
            ->whereIn('project_id', $this->plannableProjectIds())
            ->where(fn (Builder $query) => $query
                ->whereNull('sprint_id')
                ->orWhereHas('sprint', fn (Builder $sprints) => $sprints->where('status', SprintStatus::Closed)));
    }

    /**
     * @param  Collection<int, Task>  $tasks
     */
    public function add(Sprint $sprint, Collection $tasks): int
    {
        abort_unless($sprint->isOpen(), 422);

        DB::transaction(function () use ($sprint, $tasks): void {
            foreach ($tasks as $task) {
                $this->ensureCanChange($task);
                $this->attach($sprint, $task);
            }
        });

        return $tasks->count();
    }

    public function remove(Task $task): void
    {
        $this->ensureCanChange($task);

        $sprintName = $task->sprint?->name;
        $task->update(['sprint_id' => null]);
        $task->logActivity($this->actor, 'شال المهمة من '.($sprintName ?? 'الـ Sprint'));
    }

    /**
     * Start a planned sprint. Only one sprint may be active at a time.
     *
     * @return bool False when another sprint is already active.
     */
    public function start(Sprint $sprint): bool
    {
        abort_unless($sprint->status === SprintStatus::Planned, 422);

        if (Sprint::where('status', SprintStatus::Active)->exists()) {
            return false;
        }

        $sprint->update(['status' => SprintStatus::Active, 'started_at' => now()]);

        return true;
    }

    /**
     * Close a sprint. Finished tasks stay in it for the record. Unfinished ones move to the next
     * sprint (with its date rule) or leave sprints altogether. A summary is kept on the sprint.
     *
     * @return array{total: int, done: int, carried: int, removed: int}
     */
    public function close(Sprint $sprint, ?Sprint $next = null): array
    {
        abort_unless($sprint->isOpen(), 422);
        abort_if($next !== null && (! $next->isOpen() || $next->is($sprint)), 422);

        return DB::transaction(function () use ($sprint, $next): array {
            $tasks = $sprint->tasks()->with('project')->get();
            [$done, $unfinished] = $tasks->partition(fn (Task $task): bool => $task->isDone());

            foreach ($unfinished as $task) {
                if ($next !== null) {
                    $this->attach($next, $task, from: $sprint);
                } else {
                    $task->update(['sprint_id' => null]);
                    $task->logActivity($this->actor, 'انتهى '.$sprint->name.' والمهمة ما خلصت، فطلعت من الـ Sprints');
                }
            }

            $summary = [
                'total' => $tasks->count(),
                'done' => $done->count(),
                'carried' => $next ? $unfinished->count() : 0,
                'removed' => $next ? 0 : $unfinished->count(),
                'next_sprint' => $next?->name,
            ];

            $sprint->update(['status' => SprintStatus::Closed, 'closed_at' => now(), 'summary' => $summary]);

            return $summary;
        });
    }

    private function attach(Sprint $sprint, Task $task, ?Sprint $from = null): void
    {
        $oldDate = $task->due_date;
        $newDate = self::dueDateFor($sprint, $oldDate);

        $task->update(['sprint_id' => $sprint->id, 'due_date' => $newDate]);

        $message = $from
            ? 'انتقلت المهمة من '.$from->name.' إلى '.$sprint->name
            : 'أضاف المهمة إلى '.$sprint->name;

        if ($oldDate === null) {
            $message .= '، وتحدد تاريخها '.$task->due_date->translatedFormat('j F');
        } elseif ($oldDate->toDateString() !== $newDate) {
            $message .= '، وتغير التاريخ من '.$oldDate->translatedFormat('j F').' إلى '.$task->due_date->translatedFormat('j F');
        }

        $task->logActivity($this->actor, $message);
    }

    private function ensureCanChange(Task $task): void
    {
        abort_unless(Gate::forUser($this->actor)->allows('updateTasks', $task->project), 403);
    }
}
