<div wire:key="my-task-{{ $task->id }}-{{ $showCheck ? 'a' : 'r' }}" class="-mx-2 flex min-h-11 items-center gap-3 rounded-md border-b border-line-soft px-2 py-1.5 transition-colors hover:bg-hover">
    @if ($showCheck)
        <button type="button" wire:click="toggleComplete({{ $task->id }})"
            class="flex size-[18px] shrink-0 items-center justify-center rounded-full border border-line-strong text-transparent transition-colors hover:border-emerald-500 hover:text-emerald-500" aria-label="تحديد كمنتهي">
            <x-icon name="check" class="size-3" />
        </button>
    @else
        <x-status-badge :status="$task->status" />
    @endif

    <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" class="min-w-0 flex-1 truncate text-start text-sm font-medium text-fg hover:text-accent">
        {{ $task->title }}
    </button>
    @if ($task->relationLoaded('sprint') && $task->sprint?->isOpen())
        <span class="hidden h-5 shrink-0 items-center gap-1 rounded-md bg-soft px-1.5 text-[11px] font-medium text-fg-secondary sm:inline-flex"><x-icon name="flag" class="size-3 text-fg-muted" />{{ $task->sprint->name }}</span>
    @endif

    <span class="hidden w-36 items-center gap-1.5 truncate text-meta text-fg-secondary sm:flex">
        <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
        <span class="truncate">{{ $task->project->name }}</span>
    </span>

    @if ($showCheck)
        <span class="hidden w-24 sm:block"><x-status-badge :status="$task->status" /></span>
    @else
        <x-avatars :users="$task->assignees" class="w-24" />
    @endif

    <span @class(['w-20 text-end text-meta', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
</div>
