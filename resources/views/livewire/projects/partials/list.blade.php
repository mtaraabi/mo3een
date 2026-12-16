@php
    $tasksBySection = $this->tasks->sortBy([['section_position', 'asc'], ['id', 'asc']])->groupBy('section_id');
@endphp

<div class="px-6 pb-16 lg:px-8">
    <div class="task-grid sticky top-0 z-10 h-9 border-b border-line bg-canvas/95 px-2 text-xs font-medium text-fg-secondary backdrop-blur">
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
                <livewire:projects.task-row :task="$task" :can-update="$this->canUpdate" :key="'task-'.$task->id.'-'.$task->rowSignature().($this->canUpdate ? 'e' : 'r')" />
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
                                @icon('dots', 'size-4')
                            </button>
                        </x-slot:trigger>
                        <x-dropdown-item @click="renaming = true; $nextTick(() => $refs.rename.select())">@icon('pencil', 'size-4') إعادة تسمية</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, -1)">@icon('chevron-right', 'size-4 -rotate-90') نقل لفوق</x-dropdown-item>
                        <x-dropdown-item wire:click="moveSection({{ $section->id }}, 1)">@icon('chevron-left', 'size-4 -rotate-90') نقل لتحت</x-dropdown-item>
                        <div class="flex flex-wrap gap-1.5 px-2.5 py-2">
                            @foreach (\App\Enums\Color::cases() as $color)
                                <button type="button" wire:click="setSectionColor({{ $section->id }}, '{{ $color->value }}')" class="size-5 rounded-full {{ $color->dotClasses() }}" aria-label="{{ $color->value }}"></button>
                            @endforeach
                        </div>
                        <div class="my-1 border-t border-line-soft"></div>
                        <x-dropdown-item wire:click="deleteSection({{ $section->id }})" wire:confirm="تحذف القسم؟" data-confirm-text="المهام اللي فيه تنتقل لأول قسم." data-confirm-button="حذف القسم" class="!text-rose-600 dark:!text-rose-400">
                            @icon('trash', 'size-4') حذف القسم
                        </x-dropdown-item>
                    </x-dropdown>
                @endif
            </div>

            <div x-show="! collapsed">
                <div @if ($this->canUpdate) wire:sort="sortInSection" wire:sort:group="list-tasks" wire:sort:group-id="{{ $section->id }}" @endif class="min-h-2">
                    @foreach ($sectionTasks as $task)
                        <livewire:projects.task-row :task="$task" :can-update="$this->canUpdate" :key="'task-'.$task->id.'-'.$task->rowSignature().($this->canUpdate ? 'e' : 'r')" />
                    @endforeach
                </div>

                @if ($this->canCreate)
                    <div class="flex h-10 items-center gap-2 border-b border-line-soft px-2 transition-colors focus-within:bg-subtle">
                        @icon('plus', 'ms-6 size-4 text-fg-muted')
                        <input type="text" wire:model="quickAdd.section-{{ $section->id }}" wire:keydown.enter="addTask('section-{{ $section->id }}')"
                            placeholder="إضافة مهمة…" class="w-full bg-transparent text-sm text-fg placeholder:text-fg-muted focus:outline-none">
                    </div>
                @endif
            </div>
        </div>
    @endforeach

    @if ($this->canManage)
        <div class="mt-8 flex h-10 items-center gap-2 rounded-lg border border-dashed border-line-strong px-3 transition-colors focus-within:border-accent">
            @icon('plus', 'size-4 text-fg-muted')
            <input type="text" wire:model="newSectionName" wire:keydown.enter="addSection" placeholder="إضافة قسم جديد…" class="flex-1 bg-transparent text-sm font-medium text-fg placeholder:font-normal placeholder:text-fg-muted focus:outline-none">
        </div>
    @endif
    {{-- One menu for every row's status, priority and assignees, instead of a copy inside each row. --}}
    @if ($this->canUpdate)
        <div x-data="rowMenu" @row-menu.window="open($event.detail)" @keydown.escape.window="close()" @scroll.window.capture.passive="$refs.panel.contains($event.target) || close()" @resize.window="close()">
            <div x-cloak x-show="kind" x-ref="panel" @click.outside="close()" :style="position" :class="position ? '' : 'invisible'"
                x-transition:enter="transition duration-100 ease-out" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0"
                class="fixed z-40 max-h-80 w-56 overflow-y-auto rounded-lg border border-line bg-surface p-1 shadow-lg shadow-slate-900/5 dark:shadow-black/30">
                <template x-if="kind === 'status'">
                    <div>
                        @foreach (\App\Enums\TaskStatus::cases() as $status)
                            <button type="button" @click="pick('setStatus', '{{ $status->value }}')" class="flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm transition-colors hover:bg-hover"
                                :class="current === '{{ $status->value }}' ? 'font-medium text-selected-fg' : 'text-fg'">
                                <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span> {{ $status->label() }}
                            </button>
                        @endforeach
                    </div>
                </template>
                <template x-if="kind === 'priority'">
                    <div>
                        @foreach (\App\Enums\TaskPriority::cases() as $priority)
                            <button type="button" @click="pick('setPriority', '{{ $priority->value }}')" class="flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm transition-colors hover:bg-hover"
                                :class="current === '{{ $priority->value }}' ? 'font-medium text-selected-fg' : 'text-fg'">
                                @icon('flag', 'size-3.5 '.($priority->textClasses())) {{ $priority->label() }}
                            </button>
                        @endforeach
                    </div>
                </template>
                <template x-if="kind === 'assignees'">
                    <div>
                        @foreach ($this->members as $member)
                            <button type="button" @click="toggleMember({{ $member->id }})" class="flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm text-fg transition-colors hover:bg-hover">
                                <x-avatar :user="$member" size="sm" class="ring-0" />
                                <span class="flex-1 truncate">{{ $member->name }}</span>
                                <x-icon name="check" class="size-4 text-emerald-600 dark:text-emerald-400" x-show="selected.includes({{ $member->id }})" />
                            </button>
                        @endforeach
                    </div>
                </template>
            </div>
        </div>
    @endif
</div>
