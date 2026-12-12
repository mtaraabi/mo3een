<?php

namespace App\Enums;

enum Theme: string
{
    case System = 'system';
    case Light = 'light';
    case Dark = 'dark';

    public function label(): string
    {
        return match ($this) {
            self::System => 'حسب الجهاز',
            self::Light => 'فاتح',
            self::Dark => 'داكن',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::System => 'device',
            self::Light => 'sun',
            self::Dark => 'moon',
        };
    }
}
