<?php

namespace App\Livewire\Projects;

use App\Enums\Color;
use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use App\Enums\TaskStatus;
use App\Models\Project;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('المشاريع')]
class Index extends Component
{
    #[Url(as: 'create', except: false)]
    public bool $showCreate = false;

    public string $name = '';

    public string $description = '';

    public string $color = 'violet';

    public string $visibility = 'public';

    public string $template = 'phases';

    public string $defaultView = 'list';

    public bool $reviewRequired = false;

    public function mount(): void
    {
        if ($this->showCreate && Auth::user()->cannot('create', Project::class)) {
            $this->showCreate = false;
        }
    }

    /**
     * @return Collection<int, Project>
     */
    #[Computed]
    public function projects(): Collection
    {
        return Project::query()
            ->visibleTo(Auth::user())
            ->whereNull('archived_at')
            ->with(['members', 'owner'])
            ->withCount([
                'tasks as open_tasks_count' => fn ($query) => $query->where('status', '!=', TaskStatus::Done),
                'tasks as overdue_tasks_count' => fn ($query) => $query->where('status', '!=', TaskStatus::Done)->whereDate('due_date', '<', today()),
            ])
            ->orderBy('name')
            ->get();
    }

    public function create(): void
    {
        $this->authorize('create', Project::class);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::enum(Color::class)],
            'visibility' => ['required', Rule::enum(ProjectVisibility::class)],
            'template' => ['required', Rule::in(array_keys(Project::TEMPLATES))],
            'defaultView' => ['required', Rule::in(['list', 'board'])],
            'reviewRequired' => ['boolean'],
        ], attributes: ['name' => 'اسم المشروع']);

        $project = Project::create([
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'color' => $validated['color'],
            'visibility' => $validated['visibility'],
            'default_view' => $validated['defaultView'],
            'review_required' => $validated['reviewRequired'],
            'owner_id' => Auth::id(),
        ]);

        $project->members()->attach(Auth::id(), ['role' => ProjectRole::Owner->value]);
        $project->applyTemplate($validated['template']);

        $this->redirectRoute('projects.show', $project, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.projects.index');
    }
}
