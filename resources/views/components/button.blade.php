@props(['variant' => 'secondary', 'size' => 'md'])

<button {{ $attributes->merge(['type' => 'button'])->class([
    'inline-flex items-center justify-center gap-1.5 rounded-lg font-medium transition disabled:opacity-50',
    'h-9 px-3.5 text-sm' => $size === 'md',
    'h-8 px-2.5 text-xs' => $size === 'sm',
    'bg-slate-900 text-white hover:bg-slate-700' => $variant === 'primary',
    'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $variant === 'secondary',
    'text-slate-600 hover:bg-slate-100' => $variant === 'ghost',
    'bg-rose-600 text-white hover:bg-rose-700' => $variant === 'danger',
]) }}>{{ $slot }}</button>
