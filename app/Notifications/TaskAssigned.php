<?php

namespace App\Notifications;

class TaskAssigned extends TaskNotification
{
    public function message(): string
    {
        return $this->actorName().' أسند لك مهمة: '.$this->task->title;
    }
}
