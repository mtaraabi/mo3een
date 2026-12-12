<?php

namespace App\View\Components;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

class Sidebar extends Component
{
    public User $user;

    /** @var Collection<int, Project> */
    public Collection $projects;

    public int $overdueCount;

    public int $unreadCount;

    public ?Sprint $activeSprint = null;

    public function __construct()
    {
        $this->user = Auth::user();

        $this->projects = Project::query()
            ->visibleTo($this->user)
            ->whereNull('archived_at')
            ->orderBy('name')
            ->get();

        $this->overdueCount = Task::query()
            ->open()
            ->assignedTo($this->user)
            ->inActiveProjectsVisibleTo($this->user)
            ->whereDate('due_date', '<', today())
            ->count();

        $this->unreadCount = $this->user->unreadNotifications()->count();

        if ($this->user->hasPermission(Module::Sprints, PermissionAction::View)) {
            $this->activeSprint = Sprint::query()
                ->where('status', SprintStatus::Active)
                ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done)])
                ->first();
        }
    }

    public function can(Module $module, PermissionAction $action = PermissionAction::View): bool
    {
        return $this->user->hasPermission($module, $action);
    }

    public function render(): View|Closure|string
    {
        return view('components.sidebar');
    }
}
