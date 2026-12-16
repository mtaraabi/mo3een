{{-- One task row. Rendered by App\Livewire\Projects\TaskRow; actions go to the project page via $parent. --}}
<div wire:sort:item="{{ $task->id }}"
    class="task-grid group/row min-h-11 border-b border-line-soft px-2 py-1 transition-colors duration-100 hover:bg-hover">
    <div class="flex min-w-0 items-center gap-2">
        @if ($canUpdate)
            <span wire:sort:handle class="cursor-grab text-fg-muted opacity-0 group-hover/row:opacity-100" title="اسحب">
                @icon('grip', 'size-4')
            </span>
            <button type="button" wire:click="$parent.toggleComplete({{ $task->id }})"
                @class(['flex size-[18px] shrink-0 items-center justify-center rounded-full border', 'border-emerald-500 bg-emerald-500 text-white' => $task->isDone(), 'border-line-strong text-transparent hover:border-emerald-500 hover:text-emerald-500' => ! $task->isDone()])
                aria-label="تحديد كمنتهي">
                @icon('check', 'size-3')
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
            <span class="hidden h-5 shrink-0 items-center gap-1 rounded-md bg-soft px-1.5 text-[11px] font-medium text-fg-secondary sm:inline-flex" title="{{ $task->sprint->rangeLabel() }}">@icon('flag', 'size-3 text-fg-muted'){{ $task->sprint->name }}</span>
        @endif
        @if ($task->due_date)
            <span @class(['shrink-0 text-xs md:hidden', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
        @if ($task->subtasks_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex">@icon('subtasks', 'size-3.5 text-fg-muted'){{ $task->done_subtasks_count }}/{{ $task->subtasks_count }}</span>
        @endif
        @if ($task->attachments_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex">@icon('paperclip', 'size-3.5 text-fg-muted'){{ $task->attachments_count }}</span>
        @endif
        @if ($task->comments_count > 0)
            <span class="hidden shrink-0 items-center gap-0.5 text-xs tabular-nums text-fg-secondary sm:flex">@icon('chat', 'size-3.5 text-fg-muted'){{ $task->comments_count }}</span>
        @endif
    </div>

    {{-- Assignees: one shared menu for all rows (see row-menu in list.blade.php) --}}
    <div class="hidden md:block">
        @if ($canUpdate)
            <button type="button" class="row-btn px-1" aria-label="المكلفين"
                @click="$dispatch('row-menu', { kind: 'assignees', task: {{ $task->id }}, selected: {{ $task->assignees->pluck('id')->toJson() }}, el: $el })">
                @if ($task->assignees->isEmpty())
                    <span class="flex size-6 items-center justify-center rounded-full border border-dashed border-line-strong text-fg-muted">@icon('plus', 'size-3.5')</span>
                @else
                    @include('partials.avatar-stack', ['users' => $task->assignees])
                @endif
            </button>
        @else
            @include('partials.avatar-stack', ['users' => $task->assignees])
        @endif
    </div>

    {{-- Due date --}}
    <div class="hidden md:block" x-data>
        @if ($canUpdate)
            <button type="button" @click="$refs.date.showPicker()" @class(['row-btn relative', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>
                @if ($task->due_date)
                    {{ $task->dueLabel() }}
                @else
                    @icon('calendar', 'size-4 text-fg-muted')
                @endif
                <input x-ref="date" type="date" value="{{ $task->due_date?->toDateString() }}" tabindex="-1"
                    @change="$wire.$parent.setDueDate({{ $task->id }}, $event.target.value)" class="pointer-events-none absolute inset-0 opacity-0">
            </button>
        @else
            <span @class(['text-meta', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
        @endif
    </div>

    {{-- Priority --}}
    <div class="hidden md:block">
        @if ($canUpdate)
            <button type="button" class="row-btn {{ $task->priority->textClasses() }}"
                @click="$dispatch('row-menu', { kind: 'priority', task: {{ $task->id }}, current: '{{ $task->priority->value }}', el: $el })">
                @icon('flag', 'size-3.5') {{ $task->priority->label() }}
            </button>
        @else
            <span class="text-meta {{ $task->priority->textClasses() }}">{{ $task->priority->label() }}</span>
        @endif
    </div>

    {{-- Status --}}
    <div>
        @if ($canUpdate)
            <button type="button" @click="$dispatch('row-menu', { kind: 'status', task: {{ $task->id }}, current: '{{ $task->status->value }}', el: $el })">
                <span class="badge {{ $task->status->badgeClasses() }}"><span class="badge-dot"></span>{{ $task->status->label() }}@icon('chevron-down', 'size-3 opacity-60')</span>
            </button>
        @else
            <span class="badge {{ $task->status->badgeClasses() }}"><span class="badge-dot"></span>{{ $task->status->label() }}</span>
        @endif
    </div>
</div>
