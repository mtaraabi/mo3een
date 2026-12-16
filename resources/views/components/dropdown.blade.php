{{-- Simple Alpine dropdown. Usage: <x-dropdown><x-slot:trigger>...</x-slot:trigger> items </x-dropdown> --}}
@props(['align' => 'start', 'width' => 'w-48'])

<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" {{ $attributes->class(['relative']) }}>
    <div @click="open = ! open">{{ $trigger }}</div>

    <div x-cloak x-show="open"
        x-transition:enter="transition duration-150 ease-out" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition duration-100 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        @click="open = false"
        @class([
            'absolute top-full z-30 mt-1 max-h-80 overflow-y-auto rounded-lg border border-line bg-surface p-1 shadow-lg shadow-slate-900/5 dark:shadow-black/30',
            $width,
            'start-0' => $align === 'start',
            'end-0' => $align === 'end',
        ])>
        {{ $slot }}
    </div>
</div>
