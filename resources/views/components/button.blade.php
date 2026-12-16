@props(['variant' => 'secondary', 'size' => 'md'])

{{-- Buttons: 36px (md) or 32px (sm), 8px corners. Primary = the one main action on a screen. --}}
<button {{ $attributes->merge(['type' => 'button'])->class([
    'inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg font-medium whitespace-nowrap transition-colors duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 focus-visible:ring-offset-1 focus-visible:ring-offset-canvas disabled:cursor-not-allowed disabled:opacity-50 [&_svg]:size-4',
    'h-9 px-3.5 text-sm' => $size === 'md',
    'h-8 px-3 text-meta' => $size === 'sm',
    'bg-action text-white hover:bg-action-hover' => $variant === 'primary',
    'border border-line bg-surface text-fg hover:bg-hover' => $variant === 'secondary',
    'text-fg-secondary hover:bg-hover hover:text-fg' => $variant === 'ghost',
    'bg-rose-600 text-white hover:bg-rose-700 dark:bg-rose-500 dark:hover:bg-rose-400' => $variant === 'danger',
]) }}>{{ $slot }}</button>
