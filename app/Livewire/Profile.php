<?php

namespace App\Livewire;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Every user can change their own name, mention handle and password here.
 */
#[Title('حسابي')]
class Profile extends Component
{
    public string $name = '';

    public string $username = '';

    public string $currentPassword = '';

    public string $password = '';

    public string $passwordConfirmation = '';

    public function mount(): void
    {
        $this->name = Auth::user()->name;
        $this->username = (string) Auth::user()->username;
    }

    public function saveProfile(): void
    {
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['nullable', 'string', 'max:40', 'regex:/^[\p{L}\p{N}_.-]+$/u', Rule::unique('users', 'username')->ignore(Auth::id())],
        ], [
            'username.regex' => 'اسم الإشارة بدون مسافات (حروف وأرقام و _ فقط).',
        ], [
            'name' => 'الاسم',
            'username' => 'اسم الإشارة',
        ]);

        Auth::user()->update([
            'name' => $validated['name'],
            'username' => $validated['username'] ?: null,
        ]);

        $this->dispatch('toast', message: 'تم حفظ بياناتك');
    }

    public function changePassword(): void
    {
        $this->validate([
            'currentPassword' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'same:passwordConfirmation'],
        ], [
            'password.same' => 'كلمة المرور وتأكيدها غير متطابقين.',
        ], [
            'currentPassword' => 'كلمة المرور الحالية',
            'password' => 'كلمة المرور الجديدة',
        ]);

        if (! Hash::check($this->currentPassword, Auth::user()->password)) {
            $this->addError('currentPassword', 'كلمة المرور الحالية غير صحيحة.');

            return;
        }

        Auth::user()->update(['password' => $this->password]);
        $this->reset('currentPassword', 'password', 'passwordConfirmation');
        $this->dispatch('toast', message: 'تم تغيير كلمة المرور');
    }

    public function render(): View
    {
        return view('livewire.profile');
    }
}
