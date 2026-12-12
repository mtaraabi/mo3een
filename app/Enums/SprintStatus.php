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
            self::Planned => 'bg-slate-100 text-slate-700',
            self::Active => 'bg-sky-100 text-sky-800',
            self::Closed => 'bg-emerald-100 text-emerald-800',
        };
    }
}
