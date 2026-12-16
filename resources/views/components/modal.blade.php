{{-- Modal shown while the named Livewire property is true. Usage: <x-modal name="showCreate" title="..."> --}}
@props(['name', 'title' => null, 'description' => null, 'width' => 'max-w-lg'])

<div x-cloak x-show="$wire.{{ $name }}"
    x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
    x-transition:leave="transition duration-150 ease-in" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
    @keydown.escape.window="$wire.{{ $name }} = false"
    class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto bg-overlay p-4 pt-[10vh] backdrop-blur-[2px]">
    <div @click.outside="$wire.{{ $name }} = false" class="w-full {{ $width }} rounded-xl border border-line bg-surface shadow-xl">
        @if ($title)
            <div class="flex items-start justify-between gap-4 px-6 pt-5">
                <div>
                    <h2 class="text-base font-semibold text-fg">{{ $title }}</h2>
                    @if ($description)
                        <p class="mt-0.5 text-meta text-fg-secondary">{{ $description }}</p>
                    @endif
                </div>
                <button type="button" @click="$wire.{{ $name }} = false" class="-me-1.5 rounded-md p-1.5 text-fg-muted transition-colors hover:bg-hover hover:text-fg" aria-label="إغلاق">
                    <x-icon name="x" class="size-[18px]" />
                </button>
            </div>
        @endif
        <div class="px-6 pt-4 pb-6">
            {{ $slot }}
        </div>
    </div>
</div>
