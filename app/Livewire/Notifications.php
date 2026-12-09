<?php

namespace App\Livewire;

use App\Models\Task;
use Illuminate\Contracts\View\View;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('الإشعارات')]
class Notifications extends Component
{
    use WithPagination;

    public function openNotification(string $id): void
    {
        /** @var DatabaseNotification $notification */
        $notification = Auth::user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        $task = Task::with('project')->find($notification->data['task_id'] ?? 0);

        if ($task === null || Auth::user()->cannot('view', $task->project)) {
            $this->dispatch('toast', message: 'المهمة اتحذفت أو ما عاد عندك صلاحية عليها');

            return;
        }

        $this->redirect($notification->data['url'] ?? route('my-tasks'), navigate: true);
    }

    public function markAllAsRead(): void
    {
        Auth::user()->unreadNotifications->markAsRead();
    }

    public function render(): View
    {
        return view('livewire.notifications', [
            'notifications' => Auth::user()->notifications()->paginate(25),
        ]);
    }
}
