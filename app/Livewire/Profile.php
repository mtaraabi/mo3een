<?php

namespace App\Livewire;

use App\Support\AvatarUploader;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Every user can change their own photo, name, mention handle and password here.
 */
#[Title('حسابي')]
class Profile extends Component
{
    use WithFileUploads;

    /**
     * The photo is saved as soon as it is picked, like task attachments.
     */
    public ?TemporaryUploadedFile $photo = null;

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

    public function updatedPhoto(): void
    {
        $this->validate(['photo' => AvatarUploader::rules()], [
            'photo.max' => 'الصورة أكبر من '.round(config('avatars.max_kb') / 1024).' ميجا.',
            'photo.mimes' => 'الصورة لازم تكون JPG أو PNG أو WebP.',
            'photo.extensions' => 'الصورة لازم تكون JPG أو PNG أو WebP.',
        ], ['photo' => 'الصورة']);

        try {
            (new AvatarUploader)->store(Auth::user(), $this->photo);
        } catch (InvalidArgumentException) {
            $this->addError('photo', 'ما قدرنا نقرأ الصورة. جرّب صورة ثانية.');

            return;
        } finally {
            $this->photo?->delete();
            $this->photo = null;
        }

        $this->refreshWith('تم تحديث صورتك');
    }

    public function removePhoto(): void
    {
        (new AvatarUploader)->remove(Auth::user());

        $this->refreshWith('تم حذف صورتك');
    }

    /**
     * Reload the page so the sidebar and menus show the new photo too.
     */
    private function refreshWith(string $message): void
    {
        session()->flash('toast', $message);
        $this->redirectRoute('profile', navigate: true);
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
