<div wire:key="task-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
    class="{{ $columns }} group/row border-b border-slate-100 dark:border-slate-800/70 px-2 py-1.5 hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
    <div class="flex min-w-0 items-center gap-2">
        @if ($this->canUpdate)
            <span wire:sort:handle class="cursor-grab text-slate-300 dark:text-slate-600 opacity-0 group-hover/row:opacity-100" title="اسحب لنقل المهمة">
                <x-icon name="grip" class="size-4" />
            </span>
            <button type="button" wire:click="toggleComplete({{ $task->id }})"
                @class(['flex size-[18px] shrink-0 items-center justify-center rounded-full border', 'border-emerald-500 bg-emerald-500 text-white' => $task->isDone(), 'border-slate-300 dark:border-slate-700 text-transparent hover:border-emerald-500 hover:text-emerald-500' => ! $task->isDone()])
                aria-label="تحديد كمنتهي">
                <x-icon name="check" class="size-3" />
            </button>
        @else
            <span class="w-4"></span>
            <span @class(['size-[18px] shrink-0 rounded-full border', 'border-emerald-500 bg-emerald-500' => $task->isDone(), 'border-slate-300 dark:border-slate-700' => ! $task->isDone()])></span>
        @endif

        <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
            @class(['min-w-0 truncate text-start text-sm hover:text-slate-950 dark:hover:text-slate-100', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone(), 'text-slate-800 dark:text-slate-200' => ! $task->isDone()])>
            {{ $task->title }}
        </button>
        @if ($task->sprint?->isOpen())
            <span class="shrink-0 rounded-full bg-sky-50 dark:bg-sky-500/10 px-1.5 text-[10px] text-sky-700 dark:text-sky-400" title="{{ $task->sprint->rangeLabel() }}">{{ $task->sprint->name }}</span>
        @endif
        @if ($task->due_date)
            <span @class(['shrink-0 text-[11px] md:hidden', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-400 dark:text-slate-500' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
        @if ($task->subtasks_count > 0)
            <span class="flex shrink-0 items-center gap-0.5 text-[11px] text-slate-400 dark:text-slate-500"><x-icon name="subtasks" class="size-3.5" />{{ $task->done_subtasks_count }}/{{ $task->subtasks_count }}</span>
        @endif
        @if ($task->attachments_count > 0)
            <span class="flex shrink-0 items-center gap-0.5 text-[11px] text-slate-400 dark:text-slate-500"><x-icon name="paperclip" class="size-3.5" />{{ $task->attachments_count }}</span>
        @endif
        @if ($task->comments_count > 0)
            <span class="flex shrink-0 items-center gap-0.5 text-[11px] text-slate-400 dark:text-slate-500"><x-icon name="chat" class="size-3.5" />{{ $task->comments_count }}</span>
        @endif
    </div>

    {{-- Assignees --}}
    <div class="hidden md:block">
        @if ($this->canUpdate)
            <x-dropdown width="w-56">
                <x-slot:trigger>
                    <button type="button" class="flex h-7 items-center rounded px-1 hover:bg-slate-100 dark:hover:bg-slate-800">
                        @if ($task->assignees->isEmpty())
                            <span class="flex size-6 items-center justify-center rounded-full border border-dashed border-slate-300 dark:border-slate-700 text-slate-400 dark:text-slate-500"><x-icon name="plus" class="size-3.5" /></span>
                        @else
                            <x-avatars :users="$task->assignees" />
                        @endif
                    </button>
                </x-slot:trigger>
                @foreach ($this->members as $member)
                    <x-dropdown-item x-on:click.stop="void 0" wire:click="toggleAssignee({{ $task->id }}, {{ $member->id }})" wire:key="assign-{{ $task->id }}-{{ $member->id }}">
                        <x-avatar :user="$member" size="sm" class="ring-0" />
                        <span class="flex-1">{{ $member->name }}</span>
                        @if ($task->assignees->contains('id', $member->id))
                            <x-icon name="check" class="size-4 text-emerald-600 dark:text-emerald-400" />
                        @endif
                    </x-dropdown-item>
                @endforeach
            </x-dropdown>
        @else
            <x-avatars :users="$task->assignees" />
        @endif
    </div>

    {{-- Due date --}}
    <div class="hidden md:block" x-data>
        @if ($this->canUpdate)
            <button type="button" @click="$refs.date.showPicker()" @class(['relative flex h-7 items-center gap-1 rounded px-1.5 text-xs hover:bg-slate-100 dark:hover:bg-slate-800', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-600 dark:text-slate-400' => ! $task->isOverdue()])>
                @if ($task->due_date)
                    {{ $task->dueLabel() }}
                @else
                    <x-icon name="calendar" class="size-4 text-slate-300 dark:text-slate-600" />
                @endif
                <input x-ref="date" type="date" value="{{ $task->due_date?->toDateString() }}" tabindex="-1"
                    @change="$wire.setDueDate({{ $task->id }}, $event.target.value)" class="pointer-events-none absolute inset-0 opacity-0">
            </button>
        @else
            <span @class(['text-xs', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-600 dark:text-slate-400' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
    </div>

    {{-- Priority --}}
    <div class="hidden md:block">
        @if ($this->canUpdate)
            <x-dropdown width="w-36">
                <x-slot:trigger>
                    <button type="button" class="flex h-7 items-center gap-1 rounded px-1.5 text-xs hover:bg-slate-100 dark:hover:bg-slate-800 {{ $task->priority->textClasses() }}">
                        <x-icon name="flag" class="size-3.5" /> {{ $task->priority->label() }}
                    </button>
                </x-slot:trigger>
                @foreach (\App\Enums\TaskPriority::cases() as $priority)
                    <x-dropdown-item wire:click="setPriority({{ $task->id }}, '{{ $priority->value }}')" :active="$task->priority === $priority">
                        <x-icon name="flag" class="size-3.5 {{ $priority->textClasses() }}" /> {{ $priority->label() }}
                    </x-dropdown-item>
                @endforeach
            </x-dropdown>
        @else
            <span class="text-xs {{ $task->priority->textClasses() }}">{{ $task->priority->label() }}</span>
        @endif
    </div>

    {{-- Status --}}
    <div>
        @if ($this->canUpdate)
            <x-dropdown width="w-40" align="end">
                <x-slot:trigger>
                    <button type="button"><x-status-badge :status="$task->status"><x-icon name="chevron-down" class="size-3" /></x-status-badge></button>
                </x-slot:trigger>
                @foreach (\App\Enums\TaskStatus::cases() as $status)
                    <x-dropdown-item wire:click="setStatus({{ $task->id }}, '{{ $status->value }}')" :active="$task->status === $status">
                        <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span> {{ $status->label() }}
                    </x-dropdown-item>
                @endforeach
            </x-dropdown>
        @else
            <x-status-badge :status="$task->status" />
        @endif
    </div>
</div>
