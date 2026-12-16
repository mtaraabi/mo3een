<?php

namespace App\View\Components;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\SprintStatus;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\Component;

/**
 * Phone navigation: the colored top bar (part "top") and the bottom tab bar (part "bottom").
 * Hidden from large screens, where the sidebar does the job.
 */
class MobileNav extends Component
{
    public User $user;

    public int $overdueCount;

    public int $unreadCount;

    public ?Sprint $activeSprint = null;

    public bool $canSeeSprints;

    public function __construct(public string $part = 'bottom')
    {
        $this->user = Auth::user();
        $this->unreadCount = $this->user->unreadNotifications()->count();
        $this->overdueCount = $part === 'bottom'
            ? Task::query()->open()->assignedTo($this->user)->inActiveProjectsVisibleTo($this->user)->whereDate('due_date', '<', today())->count()
            : 0;
        $this->canSeeSprints = $this->user->hasPermission(Module::Sprints, PermissionAction::View);

        if ($part === 'bottom' && $this->canSeeSprints) {
            $this->activeSprint = Sprint::query()->where('status', SprintStatus::Active)->first();
        }
    }

    /**
     * Tabs as [label, icon, url, active, badge].
     *
     * @return list<array{label: string, icon: string, url: string, active: bool, badge: int, tone: string}>
     */
    public function tabs(): array
    {
        $tabs = [
            ['label' => 'مهامي', 'icon' => 'check-circle', 'url' => route('my-tasks'), 'active' => request()->routeIs('my-tasks'), 'badge' => $this->overdueCount, 'tone' => 'rose'],
            ['label' => 'المشاريع', 'icon' => 'folder', 'url' => route('projects.index'), 'active' => request()->routeIs('projects.*'), 'badge' => 0, 'tone' => ''],
        ];

        if ($this->canSeeSprints) {
            $tabs[] = ['label' => 'Sprint', 'icon' => 'flag', 'url' => $this->activeSprint ? route('sprints.show', $this->activeSprint) : route('sprints.index'), 'active' => request()->routeIs('sprints.*'), 'badge' => 0, 'tone' => ''];
        }

        $tabs[] = ['label' => 'الإشعارات', 'icon' => 'bell', 'url' => route('notifications'), 'active' => request()->routeIs('notifications'), 'badge' => $this->unreadCount, 'tone' => 'action'];

        return $tabs;
    }

    public function render(): View
    {
        return view('components.mobile-nav');
    }
}
