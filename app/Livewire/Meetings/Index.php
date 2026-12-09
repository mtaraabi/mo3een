<?php

namespace App\Livewire\Meetings;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Models\Meeting;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('الاجتماعات')]
class Index extends Component
{
    public bool $showCreate = false;

    public string $projectId = '';

    public string $title = '';

    public string $heldOn = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Meetings, PermissionAction::View), 403);

        $this->heldOn = today()->toDateString();
    }

    #[Computed]
    public function canCreate(): bool
    {
        return Auth::user()->hasPermission(Module::Meetings, PermissionAction::Create);
    }

    /**
     * @return Collection<int, Meeting>
     */
    #[Computed]
    public function meetings(): Collection
    {
        return Meeting::query()
            ->whereHas('project', fn (Builder $query) => $query->visibleTo(Auth::user()))
            ->with(['project', 'attendees'])
            ->withCount('tasks')
            ->latest('held_on')
            ->latest('id')
            ->limit(100)
            ->get();
    }

    /**
     * Projects where I can create tasks, for the new-meeting form.
     *
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::visibleTo(Auth::user())
            ->whereNull('archived_at')
            ->with('members')
            ->orderBy('name')
            ->get()
            ->filter(fn (Project $project): bool => Auth::user()->can('createTasks', $project))
            ->values();
    }

    public function create(): void
    {
        abort_unless($this->canCreate, 403);

        $validated = $this->validate([
            'projectId' => ['required', 'integer'],
            'title' => ['required', 'string', 'max:150'],
            'heldOn' => ['required', 'date'],
        ], attributes: ['projectId' => 'المشروع', 'title' => 'عنوان الاجتماع']);

        $project = Project::findOrFail($validated['projectId']);
        $this->authorize('createTasks', $project);

        $meeting = $project->meetings()->create([
            'title' => $validated['title'],
            'held_on' => $validated['heldOn'],
            'created_by' => Auth::id(),
        ]);
        $meeting->attendees()->attach(Auth::id());

        $this->redirectRoute('meetings.show', $meeting, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.meetings.index');
    }
}
