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
            self::Planned => 'bg-status-new text-status-new-fg',
            self::Active => 'bg-status-progress text-status-progress-fg',
            self::Closed => 'bg-status-done text-status-done-fg',
        };
    }
}
