<?php

namespace App\Livewire\Admin;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Models\Role;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Roles with a permission table: one row per system area, one column per action (view, create, update, delete).
 */
#[Title('الأدوار والصلاحيات')]
class Roles extends Component
{
    #[Url(as: 'role')]
    public ?int $selectedId = null;

    public string $name = '';

    public string $description = '';

    public bool $isSuper = false;

    /** @var array<int, string> Checked "module.action" keys. */
    public array $permissions = [];

    public bool $isNew = false;

    public function mount(): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Roles, PermissionAction::View), 403);

        $role = $this->selectedId ? Role::find($this->selectedId) : $this->roles->first();

        if ($role) {
            $this->select($role->id);
        }
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::withCount('users')->orderByDesc('is_super')->orderBy('name')->get();
    }

    public function can(PermissionAction $action): bool
    {
        return Auth::user()->hasPermission(Module::Roles, $action);
    }

    public function select(int $roleId): void
    {
        $role = Role::with('permissions')->findOrFail($roleId);

        $this->resetValidation();
        $this->isNew = false;
        $this->selectedId = $role->id;
        $this->name = $role->name;
        $this->description = (string) $role->description;
        $this->isSuper = $role->is_super;
        $this->permissions = $role->permissions->map->key()->values()->all();
    }

    public function newRole(): void
    {
        abort_unless($this->can(PermissionAction::Create), 403);

        $this->resetValidation();
        $this->isNew = true;
        $this->selectedId = null;
        $this->name = '';
        $this->description = '';
        $this->isSuper = false;
        $this->permissions = ['projects.view', 'tasks.view'];
    }

    /**
     * Tick or untick a whole row (all actions for one module).
     */
    public function toggleModule(string $module): void
    {
        $keys = collect(PermissionAction::cases())->map(fn (PermissionAction $action): string => $module.'.'.$action->value);
        $allChecked = $keys->every(fn (string $key): bool => in_array($key, $this->permissions, true));

        $this->permissions = $allChecked
            ? array_values(array_diff($this->permissions, $keys->all()))
            : array_values(array_unique([...$this->permissions, ...$keys->all()]));
    }

    public function save(): void
    {
        abort_unless($this->can($this->isNew ? PermissionAction::Create : PermissionAction::Update), 403);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($this->selectedId)],
            'description' => ['nullable', 'string', 'max:200'],
            'isSuper' => ['boolean'],
            'permissions' => ['array'],
            'permissions.*' => ['string'],
        ], attributes: ['name' => 'اسم الدور']);

        $role = $this->isNew ? new Role : Role::findOrFail($this->selectedId);

        abort_if(($role->is_super || $validated['isSuper']) && ! Auth::user()->isSuperAdmin(), 403);

        if (! $this->isNew && $role->is_super && ! $validated['isSuper'] && Role::where('is_super', true)->count() === 1) {
            $this->addError('isSuper', 'لازم يبقى دور واحد على الأقل بكل الصلاحيات.');

            return;
        }

        $role->fill([
            'name' => $validated['name'],
            'description' => $validated['description'] ?: null,
            'is_super' => $validated['isSuper'],
        ])->save();

        $role->syncPermissions($validated['permissions']);

        unset($this->roles);
        $this->select($role->id);
        $this->dispatch('toast', message: 'تم حفظ الدور');
    }

    public function delete(): void
    {
        abort_unless($this->can(PermissionAction::Delete), 403);

        $role = Role::withCount('users')->findOrFail($this->selectedId);

        abort_if($role->is_super && ! Auth::user()->isSuperAdmin(), 403);

        if ($role->users_count > 0) {
            $this->dispatch('toast', message: 'ما تقدر تحذف دور عليه مستخدمين. انقلهم لدور ثاني أول.');

            return;
        }

        if ($role->is_super && Role::where('is_super', true)->count() === 1) {
            $this->dispatch('toast', message: 'لازم يبقى دور واحد على الأقل بكل الصلاحيات.');

            return;
        }

        $role->delete();
        unset($this->roles);
        $this->selectedId = null;

        if ($first = $this->roles->first()) {
            $this->select($first->id);
        }
    }

    public function render(): View
    {
        return view('livewire.admin.roles');
    }
}
