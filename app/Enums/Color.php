<?php

namespace App\Enums;

/**
 * Colors available for projects and sections. Class strings are written in full so Tailwind can find them.
 */
enum Color: string
{
    case Violet = 'violet';
    case Teal = 'teal';
    case Orange = 'orange';
    case Pink = 'pink';
    case Sky = 'sky';
    case Emerald = 'emerald';
    case Amber = 'amber';
    case Rose = 'rose';
    case Slate = 'slate';

    public function dotClasses(): string
    {
        return match ($this) {
            self::Violet => 'bg-violet-500',
            self::Teal => 'bg-teal-500',
            self::Orange => 'bg-orange-500',
            self::Pink => 'bg-pink-500',
            self::Sky => 'bg-sky-500',
            self::Emerald => 'bg-emerald-500',
            self::Amber => 'bg-amber-500',
            self::Rose => 'bg-rose-500',
            self::Slate => 'bg-slate-400',
        };
    }

    public function tagClasses(): string
    {
        return match ($this) {
            self::Violet => 'bg-violet-100 text-violet-800',
            self::Teal => 'bg-teal-100 text-teal-800',
            self::Orange => 'bg-orange-100 text-orange-800',
            self::Pink => 'bg-pink-100 text-pink-800',
            self::Sky => 'bg-sky-100 text-sky-800',
            self::Emerald => 'bg-emerald-100 text-emerald-800',
            self::Amber => 'bg-amber-100 text-amber-800',
            self::Rose => 'bg-rose-100 text-rose-800',
            self::Slate => 'bg-slate-100 text-slate-700',
        };
    }
}
