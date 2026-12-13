@props(['active' => false])

<button type="button" {{ $attributes->class(['flex w-full items-center gap-2 px-3 py-1.5 text-start text-sm hover:bg-slate-50 dark:hover:bg-slate-800/60', 'font-medium text-slate-900 dark:text-slate-100' => $active, 'text-slate-700 dark:text-slate-300' => ! $active]) }}>{{ $slot }}</button>
