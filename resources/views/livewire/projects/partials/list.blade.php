@php
    $tasksBySection = $this->tasks->sortBy([['section_position', 'asc'], ['id', 'asc']])->groupBy('section_id');
    $columns = 'grid grid-cols-[minmax(0,1fr)_auto] md:grid-cols-[minmax(0,1fr)_7rem_6.5rem_6.5rem_7.5rem] items-center gap-2';
@endphp

<div class="px-6 pb-16">
    <div class="{{ $columns }} border-b border-slate-200 dark:border-slate-800 px-2 pb-2 text-xs text-slate-400 dark:text-slate-500">
        <span class="ps-12">المهمة</span>
        <span class="hidden md:block">المكلفين</span>
        <span class="hidden md:block">التاريخ</span>
        <span class="hidden md:block">الأولوية</span>
        <span>الحالة</span>
    </div>

    @if ($tasksBySection->has(''))
        <div wire:key="section-none" class="mt-4">
            <div class="flex items-center gap-2 px-1 py-1.5">
                <span class="size-2.5 rounded-[3px] bg-slate-300 dark:bg-slate-600"></span>
                <span class="font-semibold text-slate-500 dark:text-slate-400">بدون قسم</span>
                <span class="text-xs text-slate-400 dark:text-slate-500">{{ $tasksBySection->get('')->count() }}</span>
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

        <div x-data="{ collapsed: false, renaming: false }" wire:key="section-{{ $section->id }}" class="mt-4">
            <div class="group/section flex items-center gap-2 rounded-lg px-1 py-1.5 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                <button type="button" @click="collapsed = ! collapsed" class="rounded p-0.5 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-200" aria-label="طي القسم">
                    <x-icon name="chevron-down" class="size-4 transition" x-bind:class="collapsed && '-rotate-90 rtl:rotate-90'" />
                </button>
                <span class="size-2.5 rounded-[3px] {{ $section->color->dotClasses() }}"></span>

                <span x-show="! renaming" class="font-semibold text-slate-800 dark:text-slate-200" @if ($this->canManage) @dblclick="renaming = true; $nextTick(() => $refs.rename.select())" @endif>{{ $section->name }}</span>
                @if ($this->canManage)
                    <input x-cloak x-show="renaming" x-ref="rename" type="text" value="{{ $section->name }}"
                        @keydown.enter="$wire.renameSection({{ $section->id }}, $event.target.value); renaming = false"
                        @keydown.escape="renaming = false" @blur="renaming = false"
                        class="rounded border border-slate-300 dark:border-slate-700 px-2 py-0.5 text-sm font-semibold focus:outline-none">
                @endif
                <span class="text-xs text-slate-400 dark:text-slate-500">{{ $sectionTasks->count() }}</span>

                @if ($this->canManage)
                    <x-dropdown class="opacity-0 group-hover/section:opacity-100" width="w-52">
                        <x-slot:trigger>
                            <button type="button" class="rounded p-1 text-slate-400 dark:text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200" aria-label="خيارات القسم">
                                <x-icon name="dots" class="size-4" />
                            </button>
                        </x-slot:trigger>
                        <x-dropdown-item @click="renaming = true; $nextTick(() => $refs.rename.select())"><x-icon name="pencil" class="size-4" /> إعادة تسمية</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, -1)"><x-icon name="chevron-right" class="size-4 -rotate-90" /> نقل لفوق</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, 1)"><x-icon name="chevron-left" class="size-4 -rotate-90" /> نقل لتحت</x-dropdown-item>
                        <div class="flex flex-wrap gap-1.5 px-3 py-2">
                            @foreach (\App\Enums\Color::cases() as $color)
                                <button type="button" wire:click="setSectionColor({{ $section->id }}, '{{ $color->value }}')" class="size-5 rounded-full {{ $color->dotClasses() }}" aria-label="{{ $color->value }}"></button>
                            @endforeach
                        </div>
                        <div class="my-1 border-t border-slate-100 dark:border-slate-800/70"></div>
                        <x-dropdown-item wire:click="deleteSection({{ $section->id }})" wire:confirm="تحذف القسم؟" data-confirm-text="المهام اللي فيه تنتقل لأول قسم." data-confirm-button="حذف القسم" class="!text-rose-600">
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
                    <div class="border-b border-slate-100 dark:border-slate-800/70 px-2 py-1.5">
                        <input type="text" wire:model="quickAdd.section-{{ $section->id }}" wire:keydown.enter="addTask('section-{{ $section->id }}')"
                            placeholder="+ إضافة مهمة…" class="w-full bg-transparent ps-10 text-sm text-slate-700 dark:text-slate-300 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none">
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    @if ($this->canManage)
        <div class="mt-6 flex items-center gap-2 px-1">
            <x-icon name="plus" class="size-4 text-slate-400 dark:text-slate-500" />
            <input type="text" wire:model="newSectionName" wire:keydown.enter="addSection" placeholder="إضافة قسم جديد…" class="flex-1 bg-transparent text-sm text-slate-600 dark:text-slate-400 placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none">
        </div>
    @endif
</div>
