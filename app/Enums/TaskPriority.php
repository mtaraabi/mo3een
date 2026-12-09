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
            self::Low => 'text-slate-500',
            self::Medium => 'text-sky-700',
            self::High => 'text-rose-600',
        };
    }
}
