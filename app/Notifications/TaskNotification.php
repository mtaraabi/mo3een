<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Shared shape for notifications about one task: stored in the database for the bell, and sent by email.
 *
 * The bell entry is written right away. The email goes through the queue, so a slow or broken mail
 * server never blocks or breaks the action that caused it. Production needs a queue worker running.
 */
abstract class TaskNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Task $task, public ?User $actor = null)
    {
        $this->afterCommit();
    }

    /**
     * @return array<string, string>
     */
    public function viaConnections(): array
    {
        return [
            'database' => 'sync',
        ];
    }

    /**
     * The one-line message shown in the bell and used as the email subject.
     */
    abstract public function message(): string;

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->message())
            ->greeting('أهلاً '.$notifiable->name)
            ->line($this->message())
            ->line('المشروع: '.$this->task->project->name)
            ->action('فتح المهمة', $this->url())
            ->salutation(config('app.name'));
    }

    /**
     * @return array{task_id: int, project_id: int, project_name: string, task_title: string, actor_name: ?string, message: string, url: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'task_id' => $this->task->id,
            'project_id' => $this->task->project_id,
            'project_name' => $this->task->project->name,
            'task_title' => $this->task->title,
            'actor_name' => $this->actor?->name,
            'message' => $this->message(),
            'url' => $this->url(),
        ];
    }

    protected function url(): string
    {
        return route('projects.show', ['project' => $this->task->project_id, 'task' => $this->task->id]);
    }

    protected function actorName(): string
    {
        return $this->actor?->name ?? 'أحد الزملاء';
    }
}
