<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Morning email with the user's overdue tasks and the tasks due today.
 */
class DailyDigest extends Notification
{
    use Queueable;

    /**
     * @param  Collection<int, Task>  $overdue
     * @param  Collection<int, Task>  $dueToday
     */
    public function __construct(public Collection $overdue, public Collection $dueToday) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('مهامك اليوم: '.$this->dueToday->count().' لليوم، '.$this->overdue->count().' متأخرة')
            ->greeting('صباح الخير يا '.$notifiable->name);

        if ($this->overdue->isNotEmpty()) {
            $mail->line('**متأخرة:**');

            foreach ($this->overdue as $task) {
                $mail->line('• '.$task->title.' — '.$task->project->name.' (كانت مطلوبة '.$task->due_date->translatedFormat('j F').')');
            }
        }

        if ($this->dueToday->isNotEmpty()) {
            $mail->line('**اليوم:**');

            foreach ($this->dueToday as $task) {
                $mail->line('• '.$task->title.' — '.$task->project->name);
            }
        }

        return $mail->action('فتح مهامي', route('my-tasks'))->salutation(config('app.name'));
    }
}
