<?php

namespace App\Notifications;

class TaskSentToReview extends TaskNotification
{
    public function message(): string
    {
        return $this->actorName().' أرسل مهمة للمراجعة: '.$this->task->title;
    }
}
