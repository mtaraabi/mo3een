@props(['variant' => 'secondary', 'size' => 'md'])

<button {{ $attributes->merge(['type' => 'button'])->class([
    'inline-flex items-center justify-center gap-1.5 rounded-lg font-medium transition disabled:opacity-50',
    'h-9 px-3.5 text-sm' => $size === 'md',
    'h-8 px-2.5 text-xs' => $size === 'sm',
    'bg-primary-600 text-white hover:bg-primary-700 dark:bg-primary-500 dark:hover:bg-primary-400' => $variant === 'primary',
    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800/60 dark:text-slate-200 dark:hover:bg-slate-700/70' => $variant === 'secondary',
    'text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800' => $variant === 'ghost',
    'bg-rose-600 text-white hover:bg-rose-700' => $variant === 'danger',
]) }}>{{ $slot }}</button>
