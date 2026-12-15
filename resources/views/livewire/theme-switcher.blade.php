<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
    <button type="button" @click="open = ! open" class="flex size-8 items-center justify-center rounded-md text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg"
        title="المظهر: {{ $current->label() }}" aria-label="المظهر">
        <x-icon :name="$current->icon()" class="size-[18px]" />
    </button>

    <div x-cloak x-show="open" x-transition.opacity.duration.100ms
        class="absolute bottom-full end-0 z-30 mb-2 w-44 rounded-lg border border-line bg-surface p-1 shadow-lg shadow-slate-900/5 dark:shadow-black/30">
        <div class="px-2.5 pb-1 pt-1 text-xs text-fg-secondary">المظهر</div>
        @foreach (\App\Enums\Theme::cases() as $option)
            <button type="button" wire:click="setTheme('{{ $option->value }}')" @click="open = false" wire:key="theme-{{ $option->value }}"
                @class([
                    'flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm transition-colors hover:bg-hover',
                    'font-medium text-selected-fg' => $current === $option,
                    'text-fg' => $current !== $option,
                ])>
                <x-icon :name="$option->icon()" class="size-4" />
                {{ $option->label() }}
                @if ($current === $option)
                    <x-icon name="check" class="ms-auto size-4" />
                @endif
            </button>
        @endforeach
    </div>
</div>
