@php
    $tasksBySection = $this->tasks->sortBy([['section_position', 'asc'], ['id', 'asc']])->groupBy('section_id');
    $columns = 'grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_7rem_6.5rem_6.5rem_7.5rem] items-center gap-2';
@endphp

<div class="px-6 pb-16 lg:px-8">
    <div class="{{ $columns }} sticky top-0 z-10 h-9 border-b border-line bg-canvas/95 px-2 text-xs font-medium text-fg-secondary backdrop-blur">
        <span class="ps-12">المهمة</span>
        <span class="hidden md:block">المكلفين</span>
        <span class="hidden md:block">التاريخ</span>
        <span class="hidden md:block">الأولوية</span>
        <span>الحالة</span>
    </div>

    @if ($tasksBySection->has(''))
        <div wire:key="section-none" class="mt-6">
            <div class="flex h-10 items-center gap-2 px-1">
                <span class="size-2.5 rounded-[3px] bg-fg-muted"></span>
                <span class="text-base font-semibold text-fg-secondary">بدون قسم</span>
                <span class="rounded-md bg-soft px-1.5 text-xs font-medium tabular-nums text-fg-secondary">{{ $tasksBySection->get('')->count() }}</span>
            </div>
            @foreach ($tasksBySection->get('') as $task)
                @include('livewire.projects.partials.list-row', ['task' => $task, 'columns' => $columns])
            @endforeach
        </div>
    @endif

    @foreach ($this->sections as $section)
        @php
            $sectionTasks = $tasksBySection->get($section->id, collect());
        @endphp

        <div x-data="{ collapsed: false, renaming: false }" wire:key="section-{{ $section->id }}" class="mt-6">
            <div class="group/section flex h-10 items-center gap-2 rounded-lg px-1">
                <button type="button" @click="collapsed = ! collapsed" class="flex size-6 items-center justify-center rounded-md text-fg-muted transition-colors hover:bg-hover hover:text-fg" aria-label="طي القسم">
                    <x-icon name="chevron-down" class="size-4 transition-transform duration-150" x-bind:class="collapsed && '-rotate-90 rtl:rotate-90'" />
                </button>
                <span class="size-2.5 rounded-[3px] {{ $section->color->dotClasses() }}"></span>

                <span x-show="! renaming" class="text-base font-semibold text-fg" @if ($this->canManage) @dblclick="renaming = true; $nextTick(() => $refs.rename.select())" @endif>{{ $section->name }}</span>
                @if ($this->canManage)
                    <input x-cloak x-show="renaming" x-ref="rename" type="text" value="{{ $section->name }}"
                        @keydown.enter="$wire.renameSection({{ $section->id }}, $event.target.value); renaming = false"
                        @keydown.escape="renaming = false" @blur="renaming = false"
                        class="field h-8 w-64 font-semibold">
                @endif
                <span class="rounded-md bg-soft px-1.5 text-xs font-medium tabular-nums text-fg-secondary">{{ $sectionTasks->count() }}</span>

                @if ($this->canManage)
                    <x-dropdown class="opacity-0 transition-opacity group-hover/section:opacity-100 focus-within:opacity-100" width="w-52">
                        <x-slot:trigger>
                            <button type="button" class="flex size-7 items-center justify-center rounded-md text-fg-muted transition-colors hover:bg-hover hover:text-fg" aria-label="خيارات القسم">
                                <x-icon name="dots" class="size-4" />
                            </button>
                        </x-slot:trigger>
                        <x-dropdown-item @click="renaming = true; $nextTick(() => $refs.rename.select())"><x-icon name="pencil" class="size-4" /> إعادة تسمية</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, -1)"><x-icon name="chevron-right" class="size-4 -rotate-90" /> نقل لفوق</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, 1)"><x-icon name="chevron-left" class="size-4 -rotate-90" /> نقل لتحت</x-dropdown-item>
                        <div class="flex flex-wrap gap-1.5 px-2.5 py-2">
                            @foreach (\App\Enums\Color::cases() as $color)
                                <button type="button" wire:click="setSectionColor({{ $section->id }}, '{{ $color->value }}')" class="size-5 rounded-full {{ $color->dotClasses() }}" aria-label="{{ $color->value }}"></button>
                            @endforeach
                        </div>
                        <div class="my-1 border-t border-line-soft"></div>
                        <x-dropdown-item wire:click="deleteSection({{ $section->id }})" wire:confirm="تحذف القسم؟" data-confirm-text="المهام اللي فيه تنتقل لأول قسم." data-confirm-button="حذف القسم" class="!text-rose-600 dark:!text-rose-400">
                            <x-icon name="trash" class="size-4" /> حذف القسم
                        </x-dropdown-item>
                    </x-dropdown>
                @endif
            </div>

            <div x-show="! collapsed">
                <div @if ($this->canUpdate) wire:sort="sortInSection" wire:sort:group="list-tasks" wire:sort:group-id="{{ $section->id }}" @endif class="min-h-2">
                    @foreach ($sectionTasks as $task)
                        @include('livewire.projects.partials.list-row', ['task' => $task, 'columns' => $columns])
                    @endforeach
                </div>

                @if ($this->canCreate)
                    <div class="flex h-10 items-center gap-2 border-b border-line-soft px-2 transition-colors focus-within:bg-subtle">
                        <x-icon name="plus" class="ms-6 size-4 text-fg-muted" />
                        <input type="text" wire:model="quickAdd.section-{{ $section->id }}" wire:keydown.enter="addTask('section-{{ $section->id }}')"
                            placeholder="إضافة مهمة…" class="w-full bg-transparent text-sm text-fg placeholder:text-fg-muted focus:outline-none">
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    @if ($this->canManage)
        <div class="mt-8 flex h-10 items-center gap-2 rounded-lg border border-dashed border-line-strong px-3 transition-colors focus-within:border-accent">
            <x-icon name="plus" class="size-4 text-fg-muted" />
            <input type="text" wire:model="newSectionName" wire:keydown.enter="addSection" placeholder="إضافة قسم جديد…" class="flex-1 bg-transparent text-sm font-medium text-fg placeholder:font-normal placeholder:text-fg-muted focus:outline-none">
        </div>
    @endif
</div>
