<div wire:key="task-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
    class="{{ $columns }} group/row min-h-11 border-b border-line-soft px-2 py-1 transition-colors duration-100 hover:bg-hover">
    <div class="flex min-w-0 items-center gap-2">
        @if ($this->canUpdate)
            <span wire:sort:handle class="cursor-grab text-fg-muted opacity-0 transition-opacity group-hover/row:opacity-100" title="اسحب لنقل المهمة">
                <x-icon name="grip" class="size-4" />
            </span>
            <button type="button" wire:click="toggleComplete({{ $task->id }})"
                @class(['flex size-[18px] shrink-0 items-center justify-center rounded-full border', 'border-emerald-500 bg-emerald-500 text-white' => $task->isDone(), 'border-line-strong text-transparent hover:border-emerald-500 hover:text-emerald-500' => ! $task->isDone()])
                aria-label="تحديد كمنتهي">
                <x-icon name="check" class="size-3" />
            </button>
        @else
            <span class="w-4"></span>
            <span @class(['size-[18px] shrink-0 rounded-full border', 'border-emerald-500 bg-emerald-500' => $task->isDone(), 'border-line-strong' => ! $task->isDone()])></span>
        @endif

        <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
            @class(['min-w-0 truncate text-start text-sm', 'text-fg-secondary line-through decoration-fg-muted' => $task->isDone(), 'font-medium text-fg hover:text-accent' => ! $task->isDone()])>
            {{ $task->title }}
        </button>
        @if ($task->sprint?->isOpen())
            <span class="hidden h-5 shrink-0 items-center gap-1 rounded-md bg-soft px-1.5 text-[11px] font-medium text-fg-secondary sm:inline-flex" title="{{ $task->sprint->rangeLabel() }}"><x-icon name="flag" class="size-3 text-fg-muted" />{{ $task->sprint->name }}</span>
        @endif
        @if ($task->due_date)
            <span @class(['shrink-0 text-xs md:hidden', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
        @if ($task->subtasks_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex"><x-icon name="subtasks" class="size-3.5 text-fg-muted" />{{ $task->done_subtasks_count }}/{{ $task->subtasks_count }}</span>
        @endif
        @if ($task->attachments_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex"><x-icon name="paperclip" class="size-3.5 text-fg-muted" />{{ $task->attachments_count }}</span>
        @endif
        @if ($task->comments_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex"><x-icon name="chat" class="size-3.5 text-fg-muted" />{{ $task->comments_count }}</span>
        @endif
    </div>

    {{-- Assignees --}}
    <div class="hidden md:block">
        @if ($this->canUpdate)
            <x-dropdown width="w-56">
                <x-slot:trigger>
                    <button type="button" class="flex h-7 items-center rounded-md px-1 transition-colors hover:bg-hover-strong">
                        @if ($task->assignees->isEmpty())
                            <span class="flex size-6 items-center justify-center rounded-full border border-dashed border-line-strong text-fg-muted"><x-icon name="plus" class="size-3.5" /></span>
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
            <button type="button" @click="$refs.date.showPicker()" @class(['relative flex h-7 items-center gap-1 rounded-md px-1.5 text-meta transition-colors hover:bg-hover-strong', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>
                @if ($task->due_date)
                    {{ $task->dueLabel() }}
                @else
                    <x-icon name="calendar" class="size-4 text-fg-muted" />
                @endif
                <input x-ref="date" type="date" value="{{ $task->due_date?->toDateString() }}" tabindex="-1"
                    @change="$wire.setDueDate({{ $task->id }}, $event.target.value)" class="pointer-events-none absolute inset-0 opacity-0">
            </button>
        @else
            <span @class(['text-meta', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
    </div>

    {{-- Priority --}}
    <div class="hidden md:block">
        @if ($this->canUpdate)
            <x-dropdown width="w-36">
                <x-slot:trigger>
                    <button type="button" class="flex h-7 items-center gap-1 rounded-md px-1.5 text-meta transition-colors hover:bg-hover-strong {{ $task->priority->textClasses() }}">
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
            <span class="text-meta {{ $task->priority->textClasses() }}">{{ $task->priority->label() }}</span>
        @endif
    </div>

    {{-- Status --}}
    <div>
        @if ($this->canUpdate)
            <x-dropdown width="w-40" align="end">
                <x-slot:trigger>
                    <button type="button"><x-status-badge :status="$task->status"><x-icon name="chevron-down" class="size-3 opacity-60" /></x-status-badge></button>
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
