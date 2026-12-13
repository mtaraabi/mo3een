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
            self::Violet => 'bg-violet-100 dark:bg-violet-500/15 text-violet-800 dark:text-violet-300',
            self::Teal => 'bg-teal-100 dark:bg-teal-500/15 text-teal-800 dark:text-teal-300',
            self::Orange => 'bg-orange-100 dark:bg-orange-500/15 text-orange-800 dark:text-orange-300',
            self::Pink => 'bg-pink-100 dark:bg-pink-500/15 text-pink-800 dark:text-pink-300',
            self::Sky => 'bg-sky-100 dark:bg-sky-500/15 text-sky-800 dark:text-sky-300',
            self::Emerald => 'bg-emerald-100 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300',
            self::Amber => 'bg-amber-100 dark:bg-amber-500/15 text-amber-800 dark:text-amber-300',
            self::Rose => 'bg-rose-100 dark:bg-rose-500/15 text-rose-800 dark:text-rose-300',
            self::Slate => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
        };
    }
}
