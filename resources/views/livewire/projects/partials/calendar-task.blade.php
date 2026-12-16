{{-- One task on the calendar. $compact: a single line for the month grid; otherwise a small card. --}}
<div wire:key="calendar-task-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
    wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
    wire:keydown.enter="$dispatch('open-task', { id: {{ $task->id }} })"
    role="button" tabindex="0"
    title="{{ $task->title }} — {{ $task->status->label() }}"
    @class([
        'cursor-pointer select-none rounded-md border transition-[border-color,box-shadow] duration-150 hover:border-line-strong focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40',
        'flex h-6 items-center gap-1.5 px-1.5 text-xs' => $compact,
        'bg-surface p-2.5 text-xs shadow-xs shadow-slate-900/[0.04] hover:shadow-sm dark:shadow-none' => ! $compact,
        'border-line bg-surface' => $compact,
        'border-line' => ! $compact,
        'opacity-55' => $task->isDone(),
    ])>
    @if ($compact)
        <span class="size-1.5 shrink-0 rounded-full {{ $task->section?->color->dotClasses() ?? 'bg-fg-muted' }}"></span>
        <span @class(['truncate', 'line-through text-fg-secondary' => $task->isDone(), 'font-medium text-rose-700 dark:text-rose-300' => $task->isOverdue(), 'text-fg' => ! $task->isDone() && ! $task->isOverdue()])>{{ $task->title }}</span>
        @if ($task->isOverdue())
            <span class="ms-auto size-1.5 shrink-0 rounded-full bg-rose-500" title="متأخرة"></span>
        @endif
    @else
        <div class="flex items-start gap-1.5">
            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $task->status->dotClasses() }}" title="{{ $task->status->label() }}"></span>
            <span @class(['min-w-0 flex-1 text-sm leading-5 [overflow-wrap:anywhere]', 'line-through text-fg-secondary' => $task->isDone(), 'font-medium text-fg' => ! $task->isDone()])>{{ $task->title }}</span>
        </div>
        <div class="mt-2 flex items-center gap-1.5">
            @if ($task->section)
                <span class="inline-flex h-5 items-center truncate rounded-md px-1.5 text-[11px] font-medium {{ $task->section->color->tagClasses() }}">{{ $task->section->name }}</span>
            @endif
            @if ($task->isOverdue())
                <span class="text-[11px] font-medium text-rose-600 dark:text-rose-300">متأخرة</span>
            @endif
            @if ($task->priority === \App\Enums\TaskPriority::High)
                <x-icon name="flag" class="size-3.5 text-rose-500" />
            @endif
            <x-avatars :users="$task->assignees" :max="2" class="ms-auto" />
        </div>
    @endif
</div>
