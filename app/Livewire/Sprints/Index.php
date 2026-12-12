<?php

namespace App\Livewire\Sprints;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Enums\SprintStatus;
use App\Enums\TaskStatus;
use App\Models\Sprint;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('الـ Sprints')]
class Index extends Component
{
    public bool $showCreate = false;

    public string $name = '';

    public string $goal = '';

    public string $startsOn = '';

    public string $endsOn = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Sprints, PermissionAction::View), 403);
    }

    #[Computed]
    public function canCreate(): bool
    {
        return Auth::user()->hasPermission(Module::Sprints, PermissionAction::Create);
    }

    /**
     * @return Collection<int, Sprint>
     */
    #[Computed]
    public function sprints(): Collection
    {
        return Sprint::query()
            ->withCount(['tasks', 'tasks as done_tasks_count' => fn ($query) => $query->where('status', TaskStatus::Done)])
            ->orderByRaw("case status when 'active' then 0 when 'planned' then 1 else 2 end")
            ->orderBy('starts_on', 'desc')
            ->get();
    }

    /**
     * Open the form with dates that follow the latest sprint (two weeks by default).
     */
    public function openCreate(): void
    {
        abort_unless($this->canCreate, 403);

        $latest = Sprint::orderByDesc('ends_on')->first();
        $start = $latest && $latest->ends_on->isFuture() ? $latest->ends_on->toImmutable()->addDay() : today()->toImmutable();
        $length = $latest ? (int) $latest->starts_on->diffInDays($latest->ends_on) : 13;

        $this->resetValidation();
        $this->name = 'Sprint '.$start->translatedFormat('F');
        $this->goal = '';
        $this->startsOn = $start->toDateString();
        $this->endsOn = $start->addDays($length)->toDateString();
        $this->showCreate = true;
    }

    public function create(): void
    {
        abort_unless($this->canCreate, 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'goal' => ['nullable', 'string', 'max:1000'],
            'startsOn' => ['required', 'date_format:Y-m-d'],
            'endsOn' => ['required', 'date_format:Y-m-d', 'after_or_equal:startsOn'],
        ], [
            'endsOn.after_or_equal' => 'تاريخ النهاية لازم يكون بعد تاريخ البداية أو نفسه.',
        ], [
            'name' => 'الاسم',
            'startsOn' => 'تاريخ البداية',
            'endsOn' => 'تاريخ النهاية',
        ]);

        $sprint = Sprint::create([
            'name' => $validated['name'],
            'goal' => $validated['goal'] ?: null,
            'starts_on' => $validated['startsOn'],
            'ends_on' => $validated['endsOn'],
            'status' => SprintStatus::Planned,
            'created_by' => Auth::id(),
        ]);

        $this->redirectRoute('sprints.plan', $sprint, navigate: true);
    }

    public function render(): View
    {
        return view('livewire.sprints.index');
    }
}
