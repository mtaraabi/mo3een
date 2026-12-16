@php
    $tasksByStatus = $this->tasks->sortBy([['status_position', 'asc'], ['id', 'asc']])->groupBy(fn ($task) => $task->status->value);
    $doneLimit = 6;
@endphp

<div class="overflow-x-auto px-6 pb-16 lg:px-8">
    <div class="grid min-w-[56rem] grid-cols-4 gap-3">
        @foreach (\App\Enums\TaskStatus::cases() as $status)
            @php
                $columnTasks = $tasksByStatus->get($status->value, collect());
                $isDoneColumn = $status === \App\Enums\TaskStatus::Done;
                $shownTasks = $isDoneColumn && ! $showAllDone ? $columnTasks->sortByDesc('completed_at')->take($doneLimit) : $columnTasks;
            @endphp

            <div wire:key="column-{{ $status->value }}" class="flex flex-col rounded-xl bg-sidebar p-3">
                <div class="flex h-7 items-center gap-2 px-1 pb-1 text-sm font-semibold text-fg">
                    <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span>
                    {{ $status->label() }}
                    <span class="ms-auto text-meta font-medium tabular-nums text-fg-secondary">{{ $columnTasks->count() }}</span>
                </div>

                <div @if ($this->canUpdate) wire:sort="sortInStatus" wire:sort:group="board" wire:sort:group-id="{{ $status->value }}" @endif class="mt-2 flex min-h-24 flex-1 flex-col gap-2">
                    @foreach ($shownTasks as $task)
                        <div wire:key="card-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
                            wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
                            class="cursor-pointer rounded-lg border border-line bg-surface p-3 text-sm shadow-xs shadow-slate-900/[0.04] transition-[border-color,box-shadow] duration-150 hover:border-line-strong hover:shadow-sm dark:shadow-none">
                            @if ($task->section || $task->sprint?->isOpen())
                                <div class="mb-2 flex flex-wrap gap-1">
                                    @if ($task->section)
                                        <span class="inline-flex h-5 items-center rounded-md px-1.5 text-[11px] font-medium {{ $task->section->color->tagClasses() }}">{{ $task->section->name }}</span>
                                    @endif
                                    @if ($task->sprint?->isOpen())
                                        <span class="inline-flex h-5 items-center gap-1 rounded-md bg-soft px-1.5 text-[11px] font-medium text-fg-secondary"><x-icon name="flag" class="size-3 text-fg-muted" />{{ $task->sprint->name }}</span>
                                    @endif
                                </div>
                            @endif
                            <div @class(['leading-6', 'text-fg-secondary line-through decoration-fg-muted' => $task->isDone(), 'font-medium text-fg' => ! $task->isDone()])>{{ $task->title }}</div>
                            <div class="mt-2.5 flex min-h-6 flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs tabular-nums text-fg-secondary">
                                @if ($task->due_date)
                                    <span @class(['flex items-center gap-1', 'rounded-md bg-rose-500/10 px-1.5 py-0.5 font-medium text-rose-600 dark:text-rose-300' => $task->isOverdue()]) @if ($task->isOverdue()) title="متأخرة" @endif><x-icon name="calendar" @class(['size-3.5', 'text-fg-muted' => ! $task->isOverdue()]) />{{ $task->dueLabel() }}</span>
                                @endif
                                @if ($task->priority !== \App\Enums\TaskPriority::Low)
                                    <x-icon name="flag" class="size-3.5 {{ $task->priority->textClasses() }}" title="أولوية {{ $task->priority->label() }}" />
                                @endif
                                @if ($task->subtasks_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="subtasks" class="size-3.5 text-fg-muted" />{{ $task->done_subtasks_count }}/{{ $task->subtasks_count }}</span>
                                @endif
                                @if ($task->attachments_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="paperclip" class="size-3.5 text-fg-muted" />{{ $task->attachments_count }}</span>
                                @endif
                                @if ($task->comments_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="chat" class="size-3.5 text-fg-muted" />{{ $task->comments_count }}</span>
                                @endif
                                <x-avatars :users="$task->assignees" class="ms-auto" />
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($isDoneColumn && $columnTasks->count() > $doneLimit)
                    <button type="button" wire:click="$toggle('showAllDone')" class="mt-2 rounded-md px-1.5 py-1 text-start text-xs font-medium text-fg-secondary transition-colors hover:bg-hover hover:text-fg">
                        {{ $showAllDone ? 'عرض الأحدث فقط' : '+'.($columnTasks->count() - $doneLimit).' مهام منتهية مخفية' }}
                    </button>
                @endif

                @if ($this->canCreate && ! $isDoneColumn)
                    <label class="mt-2 flex h-9 items-center gap-2 rounded-lg px-2 text-fg-muted transition-colors hover:bg-hover focus-within:bg-surface focus-within:ring-1 focus-within:ring-line-strong">
                        <x-icon name="plus" class="size-4 shrink-0" />
                        <input type="text" wire:model="quickAdd.status-{{ $status->value }}" wire:keydown.enter="addTask('status-{{ $status->value }}')"
                            placeholder="إضافة مهمة" class="w-full bg-transparent text-sm text-fg placeholder:text-fg-secondary focus:outline-none">
                    </label>
                @endif
            </div>
        @endforeach
    </div>
</div>
