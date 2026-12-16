<?php

namespace App\Enums;

enum TaskPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'منخفضة',
            self::Medium => 'متوسطة',
            self::High => 'عالية',
        };
    }

    public function textClasses(): string
    {
        return match ($this) {
            self::Low => 'text-fg-secondary',
            self::Medium => 'text-amber-600 dark:text-amber-400',
            self::High => 'text-rose-600 dark:text-rose-400',
        };
    }
}
