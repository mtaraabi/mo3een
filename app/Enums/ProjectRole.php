<?php

namespace App\Enums;

enum ProjectRole: string
{
    case Owner = 'owner';
    case Member = 'member';
    case Viewer = 'viewer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'مالك',
            self::Member => 'عضو',
            self::Viewer => 'مشاهد',
        };
    }

    public function canEditTasks(): bool
    {
        return $this !== self::Viewer;
    }
}
