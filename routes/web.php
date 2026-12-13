<?php

use App\Http\Controllers\AttachmentController;
use App\Livewire\Admin\Roles;
use App\Livewire\Admin\Users;
use App\Livewire\Auth\Login;
use App\Livewire\Meetings\Editor as MeetingEditor;
use App\Livewire\Meetings\Index as MeetingsIndex;
use App\Livewire\MyTasks;
use App\Livewire\Notifications;
use App\Livewire\Profile;
use App\Livewire\Projects\Index as ProjectsIndex;
use App\Livewire\Projects\Settings as ProjectSettings;
use App\Livewire\Projects\Show as ProjectShow;
use App\Livewire\Sprints\Index as SprintsIndex;
use App\Livewire\Sprints\Plan as SprintPlan;
use App\Livewire\Sprints\Show as SprintShow;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', Login::class)->name('login');
});

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::redirect('/', '/my-tasks');

    Route::livewire('/my-tasks', MyTasks::class)->name('my-tasks');
    Route::livewire('/notifications', Notifications::class)->name('notifications');
    Route::livewire('/profile', Profile::class)->name('profile');

    Route::livewire('/projects', ProjectsIndex::class)->name('projects.index');
    Route::livewire('/projects/{project}', ProjectShow::class)->name('projects.show');
    Route::livewire('/projects/{project}/settings', ProjectSettings::class)->name('projects.settings');

    Route::livewire('/sprints', SprintsIndex::class)->name('sprints.index');
    Route::livewire('/sprints/{sprint}', SprintShow::class)->name('sprints.show');
    Route::livewire('/sprints/{sprint}/plan', SprintPlan::class)->name('sprints.plan');

    Route::livewire('/meetings', MeetingsIndex::class)->name('meetings.index');
    Route::livewire('/meetings/{meeting}', MeetingEditor::class)->name('meetings.show');

    Route::get('/attachments/{attachment}', AttachmentController::class)->name('attachments.show');

    Route::livewire('/admin/users', Users::class)->name('admin.users');
    Route::livewire('/admin/roles', Roles::class)->name('admin.roles');

    Route::post('/logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');
});
