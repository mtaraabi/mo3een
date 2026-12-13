@php
    $tasksByStatus = $this->tasks->sortBy([['status_position', 'asc'], ['id', 'asc']])->groupBy(fn ($task) => $task->status->value);
    $doneLimit = 6;
@endphp

<div class="overflow-x-auto px-6 pb-16">
    <div class="grid min-w-[56rem] grid-cols-4 gap-3">
        @foreach (\App\Enums\TaskStatus::cases() as $status)
            @php
                $columnTasks = $tasksByStatus->get($status->value, collect());
                $isDoneColumn = $status === \App\Enums\TaskStatus::Done;
                $shownTasks = $isDoneColumn && ! $showAllDone ? $columnTasks->sortByDesc('completed_at')->take($doneLimit) : $columnTasks;
            @endphp

            <div wire:key="column-{{ $status->value }}" class="flex flex-col rounded-xl bg-slate-50 dark:bg-slate-900/60 p-2">
                <div class="flex items-center gap-2 px-1.5 pb-2 pt-1 text-sm font-medium text-slate-700 dark:text-slate-300">
                    <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span>
                    {{ $status->label() }}
                    <span class="font-normal text-slate-400 dark:text-slate-500">{{ $columnTasks->count() }}</span>
                </div>

                <div @if ($this->canUpdate) wire:sort="sortInStatus" wire:sort:group="board" wire:sort:group-id="{{ $status->value }}" @endif class="flex min-h-24 flex-1 flex-col gap-2">
                    @foreach ($shownTasks as $task)
                        <div wire:key="card-{{ $task->id }}" wire:sort:item="{{ $task->id }}"
                            wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
                            @class(['cursor-pointer rounded-lg border bg-white dark:bg-slate-900 p-2.5 text-sm transition hover:border-slate-300 dark:hover:border-slate-600 hover:shadow-sm', 'border-rose-300 dark:border-rose-500/50' => $task->isOverdue(), 'border-slate-200 dark:border-slate-800' => ! $task->isOverdue()])>
                            @if ($task->section || $task->sprint?->isOpen())
                                <div class="mb-1.5 flex flex-wrap gap-1">
                                    @if ($task->section)
                                        <span class="inline-block rounded-full px-2 py-0.5 text-[11px] {{ $task->section->color->tagClasses() }}">{{ $task->section->name }}</span>
                                    @endif
                                    @if ($task->sprint?->isOpen())
                                        <span class="inline-block rounded-full bg-sky-50 dark:bg-sky-500/10 px-2 py-0.5 text-[11px] text-sky-700 dark:text-sky-400">{{ $task->sprint->name }}</span>
                                    @endif
                                </div>
                            @endif
                            <div @class(['leading-6', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone(), 'text-slate-800 dark:text-slate-200' => ! $task->isDone()])>{{ $task->title }}</div>
                            <div class="mt-2 flex items-center gap-2.5 text-[11px] text-slate-400 dark:text-slate-500">
                                @if ($task->due_date)
                                    <span @class(['flex items-center gap-0.5', 'text-rose-600 dark:text-rose-400' => $task->isOverdue()])><x-icon name="calendar" class="size-3.5" />{{ $task->dueLabel() }}</span>
                                @endif
                                @if ($task->priority === \App\Enums\TaskPriority::High)
                                    <x-icon name="flag" class="size-3.5 text-rose-500" />
                                @endif
                                @if ($task->subtasks_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="subtasks" class="size-3.5" />{{ $task->done_subtasks_count }}/{{ $task->subtasks_count }}</span>
                                @endif
                                @if ($task->attachments_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="paperclip" class="size-3.5" />{{ $task->attachments_count }}</span>
                                @endif
                                @if ($task->comments_count > 0)
                                    <span class="flex items-center gap-0.5"><x-icon name="chat" class="size-3.5" />{{ $task->comments_count }}</span>
                                @endif
                                <x-avatars :users="$task->assignees" class="ms-auto" />
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($isDoneColumn && $columnTasks->count() > $doneLimit)
                    <button type="button" wire:click="$toggle('showAllDone')" class="mt-2 px-1.5 text-start text-xs text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">
                        {{ $showAllDone ? 'عرض الأحدث فقط' : '+'.($columnTasks->count() - $doneLimit).' مهام منتهية مخفية' }}
                    </button>
                @endif

                @if ($this->canCreate && ! $isDoneColumn)
                    <input type="text" wire:model="quickAdd.status-{{ $status->value }}" wire:keydown.enter="addTask('status-{{ $status->value }}')"
                        placeholder="+ إضافة" class="mt-2 w-full rounded-lg bg-transparent px-1.5 py-1 text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:bg-white dark:focus:bg-slate-900 focus:outline-none">
                @endif
            </div>
        @endforeach
    </div>
</div>
