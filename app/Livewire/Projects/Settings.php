<?php

namespace App\Livewire\Projects;

use App\Enums\Color;
use App\Enums\ProjectRole;
use App\Enums\ProjectVisibility;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Settings extends Component
{
    public Project $project;

    public string $name = '';

    public string $description = '';

    public string $color = 'violet';

    public string $visibility = 'public';

    public string $defaultView = 'list';

    public bool $reviewRequired = false;

    public string $newMemberId = '';

    public string $newMemberRole = 'member';

    public function mount(Project $project): void
    {
        $this->authorize('update', $project);

        $this->project = $project;
        $this->name = $project->name;
        $this->description = (string) $project->description;
        $this->color = $project->color->value;
        $this->visibility = $project->visibility->value;
        $this->defaultView = $project->default_view;
        $this->reviewRequired = $project->review_required;
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function members(): Collection
    {
        return $this->project->members()->with('role')->orderBy('name')->get();
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function availableUsers(): Collection
    {
        return User::active()->whereNotIn('id', $this->members->modelKeys())->orderBy('name')->get();
    }

    public function save(): void
    {
        $this->authorize('update', $this->project);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'color' => ['required', Rule::enum(Color::class)],
            'visibility' => ['required', Rule::enum(ProjectVisibility::class)],
            'defaultView' => ['required', Rule::in(['list', 'board'])],
            'reviewRequired' => ['boolean'],
        ], attributes: ['name' => 'اسم المشروع']);

        $this->project->update([
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'color' => $validated['color'],
            'visibility' => $validated['visibility'],
            'default_view' => $validated['defaultView'],
            'review_required' => $validated['reviewRequired'],
        ]);

        if (Auth::user()->cannot('update', $this->project)) {
            $this->redirectRoute('projects.index', navigate: true);

            return;
        }

        $this->dispatch('toast', message: 'تم حفظ الإعدادات');
    }

    public function addMember(): void
    {
        $this->authorize('update', $this->project);

        $validated = $this->validate([
            'newMemberId' => ['required', Rule::exists('users', 'id')->where('is_active', true)],
            'newMemberRole' => ['required', Rule::enum(ProjectRole::class)],
        ], attributes: ['newMemberId' => 'الموظف']);

        $this->project->members()->syncWithoutDetaching([(int) $validated['newMemberId'] => ['role' => $validated['newMemberRole']]]);
        $this->reset('newMemberId', 'newMemberRole');
        unset($this->members, $this->availableUsers);
    }

    public function changeRole(int $userId, string $role): void
    {
        $this->authorize('update', $this->project);

        $role = ProjectRole::tryFrom($role) ?? abort(422);

        if ($role !== ProjectRole::Owner && $this->isLastOwner($userId)) {
            $this->dispatch('toast', message: 'لازم يبقى للمشروع مالك واحد على الأقل');
            unset($this->members);

            return;
        }

        $this->project->members()->updateExistingPivot($userId, ['role' => $role->value]);
        unset($this->members);
    }

    public function removeMember(int $userId): void
    {
        $this->authorize('update', $this->project);

        if ($this->isLastOwner($userId)) {
            $this->dispatch('toast', message: 'لازم يبقى للمشروع مالك واحد على الأقل');

            return;
        }

        $this->project->members()->detach($userId);
        unset($this->members, $this->availableUsers);

        if ($userId === Auth::id() && Auth::user()->cannot('view', $this->project->fresh())) {
            $this->redirectRoute('projects.index', navigate: true);
        }
    }

    public function archive(): void
    {
        $this->authorize('update', $this->project);

        $this->project->update(['archived_at' => $this->project->archived_at ? null : now()]);
        $this->dispatch('toast', message: $this->project->archived_at ? 'تمت أرشفة المشروع' : 'رجع المشروع من الأرشيف');
    }

    public function delete(): void
    {
        $this->authorize('delete', $this->project);

        $this->project->delete();
        $this->redirectRoute('projects.index', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.projects.settings')->title('إعدادات '.$this->project->name);
    }

    private function isLastOwner(int $userId): bool
    {
        $owners = $this->project->members()->wherePivot('role', ProjectRole::Owner->value)->pluck('users.id');

        return $owners->count() === 1 && $owners->first() === $userId;
    }
}
