<?php

namespace App\Enums;

enum TaskStatus: string
{
    case New = 'new';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    public function label(): string
    {
        return match ($this) {
            self::New => 'جديد',
            self::InProgress => 'قيد التنفيذ',
            self::Review => 'مراجعة',
            self::Done => 'منتهي',
        };
    }

    /**
     * Tailwind classes for the status badge.
     */
    public function badgeClasses(): string
    {
        return match ($this) {
            self::New => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
            self::InProgress => 'bg-sky-100 dark:bg-sky-500/15 text-sky-800 dark:text-sky-300',
            self::Review => 'bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300',
            self::Done => 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
        };
    }

    /**
     * Tailwind classes for the small status dot.
     */
    public function dotClasses(): string
    {
        return match ($this) {
            self::New => 'bg-slate-400',
            self::InProgress => 'bg-sky-500',
            self::Review => 'bg-amber-500',
            self::Done => 'bg-emerald-500',
        };
    }
}
