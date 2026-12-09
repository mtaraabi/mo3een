<?php

namespace App\Enums;

enum ProjectVisibility: string
{
    case Public = 'public';
    case Private = 'private';

    public function label(): string
    {
        return match ($this) {
            self::Public => 'عام — يشوفه كل الموظفين',
            self::Private => 'خاص — الأعضاء فقط',
        };
    }
}
