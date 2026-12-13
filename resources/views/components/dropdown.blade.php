{{-- Simple Alpine dropdown. Usage: <x-dropdown><x-slot:trigger>...</x-slot:trigger> items </x-dropdown> --}}
@props(['align' => 'start', 'width' => 'w-48'])

<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" {{ $attributes->class(['relative']) }}>
    <div @click="open = ! open">{{ $trigger }}</div>

    <div x-cloak x-show="open" x-transition.opacity.duration.100ms @click="open = false"
        @class([
            'absolute top-full z-30 mt-1 rounded-lg border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 py-1 shadow-lg',
            $width,
            'start-0' => $align === 'start',
            'end-0' => $align === 'end',
        ])>
        {{ $slot }}
    </div>
</div>
