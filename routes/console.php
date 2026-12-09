<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tasks:daily-digest')
    ->dailyAt('08:00')
    ->timezone('Asia/Riyadh')
    ->withoutOverlapping()
    ->onOneServer();
