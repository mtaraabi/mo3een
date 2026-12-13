{{-- Modal shown while the named Livewire property is true. Usage: <x-modal name="showCreate" title="..."> --}}
@props(['name', 'title' => null, 'width' => 'max-w-lg'])

<div x-cloak x-show="$wire.{{ $name }}" x-transition.opacity
    @keydown.escape.window="$wire.{{ $name }} = false"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-slate-900/40 dark:bg-black/60 p-4 pt-[10vh]">
    <div @click.outside="$wire.{{ $name }} = false" class="w-full {{ $width }} rounded-xl bg-white dark:bg-slate-900 shadow-xl">
        @if ($title)
            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800/70 px-5 py-3">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ $title }}</h2>
                <button type="button" @click="$wire.{{ $name }} = false" class="rounded p-1 text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-600 dark:hover:text-slate-300" aria-label="إغلاق">
                    <x-icon name="x" class="size-5" />
                </button>
            </div>
        @endif
        <div class="p-5">
            {{ $slot }}
        </div>
    </div>
</div>
