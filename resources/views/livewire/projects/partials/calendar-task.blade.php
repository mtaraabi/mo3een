{{-- One task on the calendar. $compact: a single line for the month grid; otherwise a small card. --}}
<div wire:key="calendar-task-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
    wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
    wire:keydown.enter="$dispatch('open-task', { id: {{ $task->id }} })"
    role="button" tabindex="0"
    title="{{ $task->title }} — {{ $task->status->label() }}"
    @class([
        'cursor-pointer select-none rounded-md border transition hover:border-slate-300 dark:hover:border-slate-600 hover:shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-slate-400 dark:focus-visible:ring-slate-500',
        'flex items-center gap-1 px-1.5 py-0.5 text-[11px] leading-5' => $compact,
        'bg-white dark:bg-slate-900 p-2 text-xs' => ! $compact,
        'border-rose-300 dark:border-rose-500/50 bg-rose-50/60 dark:bg-rose-500/10' => $compact && $task->isOverdue(),
        'border-rose-300 dark:border-rose-500/50' => ! $compact && $task->isOverdue(),
        'border-transparent bg-slate-100/80 dark:bg-slate-800/70' => $compact && ! $task->isOverdue(),
        'border-slate-200 dark:border-slate-800' => ! $compact && ! $task->isOverdue(),
        'opacity-60' => $task->isDone(),
    ])>
    @if ($compact)
        <span class="size-1.5 shrink-0 rounded-full {{ $task->section?->color->dotClasses() ?? 'bg-slate-300' }}"></span>
        <span @class(['truncate', 'line-through text-slate-500 dark:text-slate-400' => $task->isDone(), 'text-slate-700 dark:text-slate-300' => ! $task->isDone()])>{{ $task->title }}</span>
    @else
        <div class="flex items-start gap-1.5">
            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $task->status->dotClasses() }}" title="{{ $task->status->label() }}"></span>
            <span @class(['min-w-0 flex-1 leading-5 [overflow-wrap:anywhere]', 'line-through text-slate-500 dark:text-slate-400' => $task->isDone(), 'text-slate-800 dark:text-slate-200' => ! $task->isDone()])>{{ $task->title }}</span>
        </div>
        <div class="mt-1.5 flex items-center gap-1.5">
            @if ($task->section)
                <span class="truncate rounded-full px-1.5 py-px text-[10px] {{ $task->section->color->tagClasses() }}">{{ $task->section->name }}</span>
            @endif
            @if ($task->priority === \App\Enums\TaskPriority::High)
                <x-icon name="flag" class="size-3.5 text-rose-500" />
            @endif
            <x-avatars :users="$task->assignees" :max="2" class="ms-auto" />
        </div>
    @endif
</div>
