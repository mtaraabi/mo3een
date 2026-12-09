<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Models\User;
use App\Notifications\DailyDigest;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('tasks:daily-digest')]
#[Description('Email every active user their overdue tasks and the tasks due today')]
class SendDailyDigest extends Command
{
    public function handle(): int
    {
        $sent = 0;

        User::active()->each(function (User $user) use (&$sent): void {
            $tasks = Task::query()
                ->open()
                ->assignedTo($user)
                ->inActiveProjectsVisibleTo($user)
                ->whereDate('due_date', '<=', today())
                ->with('project')
                ->orderBy('due_date')
                ->get();

            if ($tasks->isEmpty()) {
                return;
            }

            [$dueToday, $overdue] = $tasks->partition(fn (Task $task): bool => $task->due_date->isToday());

            $user->notify(new DailyDigest($overdue->values(), $dueToday->values()));
            $sent++;
        });

        $this->info("Sent {$sent} digests.");

        return self::SUCCESS;
    }
}
