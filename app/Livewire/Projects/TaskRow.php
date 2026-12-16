<?php

namespace App\Livewire\Projects;

use App\Models\Task;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * One task row in a project's List view.
 *
 * The row has no actions of its own: its buttons call the project page ($parent) and the shared
 * row menu. The page gives each row a wire:key that includes Task::rowSignature(), so when the page
 * re-renders, rows whose content didn't change are skipped and only changed rows are drawn again.
 */
class TaskRow extends Component
{
    #[Locked]
    public Task $task;

    #[Locked]
    public bool $canUpdate = false;

    /**
     * Rows normally never call the server themselves. If one does (a $refresh from an old page),
     * make sure the person can still see the project.
     */
    public function hydrate(): void
    {
        $this->authorize('view', $this->task->project);
    }

    public function render(): View
    {
        return view('livewire.projects.task-row');
    }
}
