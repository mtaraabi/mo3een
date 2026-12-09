<?php

namespace App\Livewire\Admin;

use App\Enums\Module;
use App\Enums\PermissionAction;
use App\Models\Role;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('المستخدمين')]
class Users extends Component
{
    #[Url(except: '')]
    public string $search = '';

    public bool $showForm = false;

    public ?int $editingId = null;

    public string $name = '';

    public string $username = '';

    public string $email = '';

    public string $password = '';

    public string $roleId = '';

    public bool $isActive = true;

    public function mount(): void
    {
        $this->ensureAllowed(PermissionAction::View);
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function users(): Collection
    {
        return User::query()
            ->with('role')
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$this->search}%")
                ->orWhere('email', 'like', "%{$this->search}%")))
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Role>
     */
    #[Computed]
    public function roles(): Collection
    {
        return Role::orderBy('name')->get();
    }

    public function can(PermissionAction $action): bool
    {
        return Auth::user()->hasPermission(Module::Users, $action);
    }

    public function create(): void
    {
        $this->ensureAllowed(PermissionAction::Create);

        $this->resetForm();
        $this->roleId = (string) (Role::where('name', 'موظف')->value('id') ?? '');
        $this->showForm = true;
    }

    public function edit(int $userId): void
    {
        $this->ensureAllowed(PermissionAction::Update);

        $user = User::findOrFail($userId);

        $this->resetForm();
        $this->editingId = $user->id;
        $this->name = $user->name;
        $this->username = (string) $user->username;
        $this->email = $user->email;
        $this->roleId = (string) $user->role_id;
        $this->isActive = $user->is_active;
        $this->showForm = true;
    }

    public function save(): void
    {
        $this->ensureAllowed($this->editingId ? PermissionAction::Update : PermissionAction::Create);

        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:40', 'regex:/^[\p{L}\p{N}_.-]+$/u', Rule::unique('users', 'username')->ignore($this->editingId)],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($this->editingId)],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', 'min:8'],
            'roleId' => ['required', Rule::exists('roles', 'id')],
            'isActive' => ['boolean'],
        ], [
            'username.regex' => 'اسم الإشارة بدون مسافات (حروف وأرقام و _ فقط).',
        ], [
            'name' => 'الاسم',
            'username' => 'اسم الإشارة',
            'email' => 'البريد',
            'password' => 'كلمة المرور',
            'roleId' => 'الدور',
        ]);

        if ($this->editingId === Auth::id() && ! $validated['isActive']) {
            $this->addError('isActive', 'ما تقدر توقف حسابك.');

            return;
        }

        $attributes = [
            'name' => $validated['name'],
            'username' => $validated['username'] ?: null,
            'email' => $validated['email'],
            'role_id' => (int) $validated['roleId'],
            'is_active' => $validated['isActive'],
        ];

        if ($validated['password']) {
            $attributes['password'] = $validated['password'];
        }

        $this->editingId
            ? User::findOrFail($this->editingId)->update($attributes)
            : User::create($attributes);

        $this->showForm = false;
        $this->resetForm();
        unset($this->users);
        $this->dispatch('toast', message: 'تم الحفظ');
    }

    public function render(): View
    {
        return view('livewire.admin.users');
    }

    private function resetForm(): void
    {
        $this->reset('editingId', 'name', 'username', 'email', 'password', 'roleId', 'isActive');
        $this->resetValidation();
    }

    private function ensureAllowed(PermissionAction $action): void
    {
        abort_unless(Auth::user()->hasPermission(Module::Users, $action), 403);
    }
}
