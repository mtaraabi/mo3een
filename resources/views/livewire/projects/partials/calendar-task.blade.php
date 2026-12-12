{{-- One task on the calendar. $compact: a single line for the month grid; otherwise a small card. --}}
<div wire:key="calendar-task-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
    wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
    title="{{ $task->title }} — {{ $task->status->label() }}"
    @class([
        'cursor-pointer select-none rounded-md border transition hover:border-slate-300 hover:shadow-sm',
        'flex items-center gap-1 px-1.5 py-0.5 text-[11px] leading-5' => $compact,
        'bg-white p-2 text-xs' => ! $compact,
        'border-rose-300 bg-rose-50/60' => $compact && $task->isOverdue(),
        'border-rose-300' => ! $compact && $task->isOverdue(),
        'border-transparent bg-slate-100/80' => $compact && ! $task->isOverdue(),
        'border-slate-200' => ! $compact && ! $task->isOverdue(),
        'opacity-60' => $task->isDone(),
    ])>
    @if ($compact)
        <span class="size-1.5 shrink-0 rounded-full {{ $task->section?->color->dotClasses() ?? 'bg-slate-300' }}"></span>
        <span @class(['truncate', 'line-through text-slate-500' => $task->isDone(), 'text-slate-700' => ! $task->isDone()])>{{ $task->title }}</span>
    @else
        <div class="flex items-start gap-1.5">
            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $task->status->dotClasses() }}" title="{{ $task->status->label() }}"></span>
            <span @class(['flex-1 leading-5', 'line-through text-slate-500' => $task->isDone(), 'text-slate-800' => ! $task->isDone()])>{{ $task->title }}</span>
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
