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
            self::New => 'bg-status-new text-status-new-fg',
            self::InProgress => 'bg-status-progress text-status-progress-fg',
            self::Review => 'bg-status-review text-status-review-fg',
            self::Done => 'bg-status-done text-status-done-fg',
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
