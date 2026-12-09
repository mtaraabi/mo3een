<?php

namespace App\Notifications;

class TaskMentioned extends TaskNotification
{
    public function message(): string
    {
        return $this->actorName().' أشار لك في تعليق على: '.$this->task->title;
    }
}
