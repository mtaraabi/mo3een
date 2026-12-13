<?php

namespace App\Enums;

enum SprintStatus: string
{
    case Planned = 'planned';
    case Active = 'active';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Planned => 'مخطط',
            self::Active => 'نشط',
            self::Closed => 'منتهي',
        };
    }

    public function badgeClasses(): string
    {
        return match ($this) {
            self::Planned => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
            self::Active => 'bg-sky-100 dark:bg-sky-500/15 text-sky-800 dark:text-sky-300',
            self::Closed => 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
        };
    }
}
