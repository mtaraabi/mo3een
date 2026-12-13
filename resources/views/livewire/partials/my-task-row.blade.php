<div wire:key="my-task-{{ $task->id }}-{{ $showCheck ? 'a' : 'r' }}" class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800/70 py-2 hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
    @if ($showCheck)
        <button type="button" wire:click="toggleComplete({{ $task->id }})"
            class="flex size-[18px] shrink-0 items-center justify-center rounded-full border border-slate-300 dark:border-slate-700 text-transparent hover:border-emerald-500 hover:text-emerald-500" aria-label="تحديد كمنتهي">
            <x-icon name="check" class="size-3" />
        </button>
    @else
        <x-status-badge :status="$task->status" />
    @endif

    <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" class="min-w-0 flex-1 truncate text-start text-sm text-slate-800 dark:text-slate-200 hover:text-slate-950 dark:hover:text-slate-100">
        {{ $task->title }}
    </button>
    @if ($task->relationLoaded('sprint') && $task->sprint?->isOpen())
        <span class="hidden shrink-0 rounded-full bg-sky-50 dark:bg-sky-500/10 px-1.5 text-[10px] text-sky-700 dark:text-sky-400 sm:inline">{{ $task->sprint->name }}</span>
    @endif

    <span class="hidden w-36 items-center gap-1.5 truncate text-xs text-slate-500 dark:text-slate-400 sm:flex">
        <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
        <span class="truncate">{{ $task->project->name }}</span>
    </span>

    @if ($showCheck)
        <span class="hidden w-24 sm:block"><x-status-badge :status="$task->status" /></span>
    @else
        <x-avatars :users="$task->assignees" class="w-24" />
    @endif

    <span @class(['w-20 text-end text-xs', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-500 dark:text-slate-400' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
</div>
