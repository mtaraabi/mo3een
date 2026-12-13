<div x-data="{ open: false }" @click.outside="open = false" @keydown.escape.window="open = false" class="relative">
    <button type="button" @click="open = ! open" class="rounded p-1.5 text-slate-400 hover:bg-slate-200 hover:text-slate-700 dark:text-slate-500 dark:hover:bg-slate-800 dark:hover:text-slate-200"
        title="المظهر: {{ $current->label() }}" aria-label="المظهر">
        <x-icon :name="$current->icon()" class="size-[18px]" />
    </button>

    <div x-cloak x-show="open" x-transition.opacity.duration.100ms
        class="absolute bottom-full end-0 z-30 mb-2 w-40 rounded-lg border border-slate-200 bg-white py-1 shadow-lg dark:border-slate-700 dark:bg-slate-800">
        <div class="px-3 pb-1 pt-1.5 text-[11px] text-slate-400 dark:text-slate-500">المظهر</div>
        @foreach (\App\Enums\Theme::cases() as $option)
            <button type="button" wire:click="setTheme('{{ $option->value }}')" @click="open = false" wire:key="theme-{{ $option->value }}"
                @class([
                    'flex w-full items-center gap-2 px-3 py-1.5 text-start text-sm hover:bg-slate-50 dark:hover:bg-slate-700/60',
                    'font-medium text-primary-700 dark:text-primary-300' => $current === $option,
                    'text-slate-700 dark:text-slate-300' => $current !== $option,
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
