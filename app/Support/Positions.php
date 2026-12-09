<?php

namespace App\Support;

use App\Models\Task;
use Illuminate\Database\Eloquent\Builder;

/**
 * Places a task at a position inside an ordered group (a section in the list, a status column in the board).
 */
class Positions
{
    /**
     * @param  Builder<Task>  $group  Tasks in the destination group, without the moved task.
     */
    public static function place(Task $task, Builder $group, string $column, int $position): void
    {
        $ids = $group->whereKeyNot($task->id)->orderBy($column)->orderBy('id')->pluck('id')->all();

        array_splice($ids, max(0, min($position, count($ids))), 0, [$task->id]);

        foreach ($ids as $index => $id) {
            Task::whereKey($id)->update([$column => $index]);
        }
    }
}
