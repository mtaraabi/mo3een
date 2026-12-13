@php
    $progress = $sprint->progress();
    $percent = $progress['total'] > 0 ? round($progress['done'] / $progress['total'] * 100) : 0;
    $tasksByStatus = $this->tasks->groupBy(fn ($task) => $task->status->value);
    $editable = $this->editableProjects;
@endphp

<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-slate-200 dark:border-slate-800 px-6 pt-5 pb-4">
        <a href="{{ route('sprints.index') }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">
            <x-icon name="chevron-right" class="size-4" /> الـ Sprints
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $sprint->name }}</h1>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $sprint->status->badgeClasses() }}">{{ $sprint->status->label() }}</span>
            <span class="text-sm text-slate-500 dark:text-slate-400">{{ $sprint->rangeLabel() }}</span>
            @if ($sprint->isActive())
                <span @class(['text-sm', 'text-rose-600 dark:text-rose-400' => $sprint->ends_on->isBefore(today()), 'text-sky-700 dark:text-sky-400' => ! $sprint->ends_on->isBefore(today())])>· {{ $sprint->timeLeftLabel() }}</span>
            @endif

            <div class="ms-auto flex flex-wrap items-center gap-2">
                @if ($this->canManage && $sprint->isOpen())
                    <a href="{{ route('sprints.plan', $sprint) }}" wire:navigate>
                        <x-button size="sm"><x-icon name="plus" class="size-4" /> إضافة مهام</x-button>
                    </a>
                    <x-button size="sm" variant="ghost" wire:click="openEdit"><x-icon name="pencil" class="size-4" /> تعديل</x-button>
                    @if ($sprint->status === \App\Enums\SprintStatus::Planned)
                        <x-button size="sm" variant="primary" wire:click="start"><x-icon name="sun" class="size-4" /> بدء الـ Sprint</x-button>
                    @else
                        <x-button size="sm" variant="primary" wire:click="openClose"><x-icon name="check" class="size-4" /> إنهاء الـ Sprint</x-button>
                    @endif
                @endif
            </div>
        </div>

        @if ($sprint->goal)
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-400"><span class="text-slate-400 dark:text-slate-500">الهدف:</span> {{ $sprint->goal }}</p>
        @endif

        @if ($sprint->isActive() && $sprint->ends_on->isBefore(today()) && $this->canManage)
            <div class="mt-3 flex items-center gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 px-3 py-2 text-sm text-rose-800 dark:text-rose-300">
                <x-icon name="alert" class="size-4" />
                فترة الـ Sprint خلصت. أنهِه عشان تنتقل المهام اللي ما خلصت للي بعده.
            </div>
        @endif

        <div class="mt-4 flex items-center gap-3">
            <div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ $percent }}%"></div>
            </div>
            <span class="text-sm text-slate-700 dark:text-slate-300">{{ $progress['done'] }} من {{ $progress['total'] }} منتهية ({{ $percent }}٪)</span>
        </div>

        @if ($sprint->status === \App\Enums\SprintStatus::Closed && $sprint->summary)
            <div class="mt-3 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 px-3 py-2 text-sm text-emerald-900 dark:text-emerald-200">
                انتهى {{ $sprint->closed_at->translatedFormat('j F') }}: انخطط {{ $sprint->summary['total'] }}، خلص {{ $sprint->summary['done'] }}
                @if ($sprint->summary['carried'] > 0)
                    ، وانتقل {{ $sprint->summary['carried'] }} إلى {{ $sprint->summary['next_sprint'] }}
                @endif
                @if ($sprint->summary['removed'] > 0)
                    ، وطلع {{ $sprint->summary['removed'] }} بدون Sprint
                @endif
            </div>
        @endif

        <div class="mt-4 flex items-end gap-5 text-sm">
            <button type="button" wire:click="$set('tab', 'board')"
                @class(['-mb-4 flex items-center gap-1.5 border-b-2 pb-3', 'border-primary-600 font-medium text-slate-900 dark:border-primary-400 dark:text-slate-100' => $tab === 'board', 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100' => $tab !== 'board'])>
                <x-icon name="board" class="size-4" /> Board
            </button>
            <button type="button" wire:click="$set('tab', 'people')"
                @class(['-mb-4 flex items-center gap-1.5 border-b-2 pb-3', 'border-primary-600 font-medium text-slate-900 dark:border-primary-400 dark:text-slate-100' => $tab === 'people', 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100' => $tab !== 'people'])>
                <x-icon name="users" class="size-4" /> حسب الموظف
            </button>
        </div>
    </div>

    <div class="flex-1 px-6 py-4">
        @if ($this->hiddenCount > 0)
            <p class="mb-3 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                <x-icon name="lock" class="size-3.5" /> فيه {{ $this->hiddenCount }} مهام في مشاريع خاصة ما أنت عضو فيها، محسوبة في التقدم بس ما تظهر لك.
            </p>
        @endif

        @if ($this->tasks->isEmpty())
            <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-10 text-center">
                <p class="font-medium text-slate-800 dark:text-slate-200">ما فيه مهام في هذا الـ Sprint</p>
                @if ($this->canManage && $sprint->isOpen())
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">اختر المهام من كل المشاريع، وتواريخها تتظبط تلقائياً على فترة الـ Sprint.</p>
                    <a href="{{ route('sprints.plan', $sprint) }}" wire:navigate class="mt-4 inline-block"><x-button variant="primary">اختيار المهام</x-button></a>
                @endif
            </div>
        @elseif ($tab === 'board')
            <div class="overflow-x-auto pb-10">
                <div class="grid min-w-[56rem] grid-cols-4 gap-3">
                    @foreach (\App\Enums\TaskStatus::cases() as $status)
                        @php
                            $columnTasks = $tasksByStatus->get($status->value, collect());
                        @endphp
                        <div wire:key="sprint-column-{{ $status->value }}" class="flex flex-col rounded-xl bg-slate-50 dark:bg-slate-900/60 p-2">
                            <div class="flex items-center gap-2 px-1.5 pb-2 pt-1 text-sm font-medium text-slate-700 dark:text-slate-300">
                                <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span>
                                {{ $status->label() }}
                                <span class="font-normal text-slate-400 dark:text-slate-500">{{ $columnTasks->count() }}</span>
                            </div>
                            <div wire:sort="moveToStatus" wire:sort:group="sprint-board" wire:sort:group-id="{{ $status->value }}" class="flex min-h-24 flex-1 flex-col gap-2">
                                @foreach ($columnTasks as $task)
                                    <div wire:key="sprint-card-{{ $task->id }}" @if ($editable[$task->project_id] ?? false) wire:sort:item="{{ $task->id }}" @endif
                                        wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
                                        @class(['cursor-pointer rounded-lg border bg-white dark:bg-slate-900 p-2.5 text-sm transition hover:border-slate-300 dark:hover:border-slate-600 hover:shadow-sm', 'border-rose-300 dark:border-rose-500/50' => $task->isOverdue(), 'border-slate-200 dark:border-slate-800' => ! $task->isOverdue()])>
                                        <div class="mb-1.5 flex items-center gap-1.5 text-[11px] text-slate-500 dark:text-slate-400">
                                            <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
                                            <span class="truncate">{{ $task->project->name }}</span>
                                        </div>
                                        <div @class(['leading-6 [overflow-wrap:anywhere]', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone(), 'text-slate-800 dark:text-slate-200' => ! $task->isDone()])>{{ $task->title }}</div>
                                        <div class="mt-2 flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                            @if ($task->due_date)
                                                <span @class(['flex items-center gap-0.5', 'text-rose-600 dark:text-rose-400' => $task->isOverdue()])><x-icon name="calendar" class="size-3.5" />{{ $task->dueLabel() }}</span>
                                            @endif
                                            @if ($task->priority === \App\Enums\TaskPriority::High)
                                                <x-icon name="flag" class="size-3.5 text-rose-500" />
                                            @endif
                                            <x-avatars :users="$task->assignees" class="ms-auto" />
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <div class="space-y-4 pb-10">
                @foreach ($this->people as $person)
                    @php
                        $personPercent = round($person['done'] / max(1, $person['tasks']->count()) * 100);
                    @endphp
                    <section wire:key="person-{{ $person['user']?->id ?? 'none' }}" class="rounded-xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-3 border-b border-slate-100 dark:border-slate-800/70 px-4 py-3">
                            @if ($person['user'])
                                <x-avatar :user="$person['user']" class="ring-0" />
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ $person['user']->name }}</span>
                            @else
                                <span class="flex size-7 items-center justify-center rounded-full border border-dashed border-slate-300 dark:border-slate-700 text-slate-400 dark:text-slate-500"><x-icon name="user" class="size-4" /></span>
                                <span class="font-medium text-slate-500 dark:text-slate-400">بدون مكلف</span>
                            @endif
                            <div class="ms-auto flex w-48 items-center gap-2">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $personPercent }}%"></div>
                                </div>
                                <span class="text-xs text-slate-600 dark:text-slate-400">{{ $person['done'] }}/{{ $person['tasks']->count() }}</span>
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @foreach ($person['tasks'] as $task)
                                <div wire:key="person-task-{{ $person['user']?->id ?? 'none' }}-{{ $task->id }}" class="group/row flex items-center gap-3 px-4 py-2 hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <x-status-badge :status="$task->status" />
                                    <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" @class(['min-w-0 flex-1 truncate text-start text-sm', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone(), 'text-slate-800 dark:text-slate-200' => ! $task->isDone()])>{{ $task->title }}</button>
                                    <span class="hidden w-36 items-center gap-1.5 truncate text-xs text-slate-500 dark:text-slate-400 sm:flex">
                                        <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
                                        <span class="truncate">{{ $task->project->name }}</span>
                                    </span>
                                    <span @class(['w-20 text-end text-xs', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-500 dark:text-slate-400' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
                                    @if ($this->canManage && $sprint->isOpen() && ($editable[$task->project_id] ?? false))
                                        <button type="button" wire:click="removeTask({{ $task->id }})" class="rounded p-1 text-slate-300 dark:text-slate-600 opacity-0 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400 group-hover/row:opacity-100" title="شيلها من الـ Sprint">
                                            <x-icon name="x" class="size-4" />
                                        </button>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>

    {{-- Edit --}}
    <x-modal name="showEdit" title="تعديل الـ Sprint">
        <form wire:submit="saveEdit" class="space-y-4">
            <div>
                <x-input-label for="name">الاسم</x-input-label>
                <input wire:model="name" id="name" type="text" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="name" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="startsOn">البداية</x-input-label>
                    <input wire:model="startsOn" id="startsOn" type="date" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                    <x-input-error for="startsOn" />
                </div>
                <div>
                    <x-input-label for="endsOn">النهاية</x-input-label>
                    <input wire:model="endsOn" id="endsOn" type="date" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                    <x-input-error for="endsOn" />
                </div>
            </div>
            <p class="-mt-2 text-xs text-slate-500 dark:text-slate-400">تغيير التواريخ ما يغيّر تواريخ المهام اللي أضفتها قبل.</p>
            <div>
                <x-input-label for="goal">الهدف</x-input-label>
                <textarea wire:model="goal" id="goal" rows="2" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none"></textarea>
            </div>
            <div class="flex items-center gap-2">
                @if ($this->canDelete)
                    <x-button variant="ghost" size="sm" class="text-rose-600 dark:text-rose-400" wire:click="delete" wire:confirm="تحذف الـ Sprint؟" data-confirm-text="المهام تبقى في مشاريعها بتواريخها." data-confirm-button="حذف الـ Sprint">
                        <x-icon name="trash" class="size-4" /> حذف
                    </x-button>
                @endif
                <x-button class="ms-auto" wire:click="$set('showEdit', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">حفظ</x-button>
            </div>
        </form>
    </x-modal>

    {{-- Close --}}
    <x-modal name="showClose" title="إنهاء {{ $sprint->name }}">
        @php
            $unfinished = $progress['total'] - $progress['done'];
        @endphp
        <form wire:submit="close" class="space-y-4">
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-lg bg-emerald-50 dark:bg-emerald-500/10 p-3">
                    <div class="text-2xl font-semibold text-emerald-700 dark:text-emerald-400">{{ $progress['done'] }}</div>
                    <div class="text-xs text-emerald-800 dark:text-emerald-300">منتهية، تبقى في سجل هذا الـ Sprint</div>
                </div>
                <div class="rounded-lg bg-amber-50 dark:bg-amber-500/10 p-3">
                    <div class="text-2xl font-semibold text-amber-700 dark:text-amber-400">{{ $unfinished }}</div>
                    <div class="text-xs text-amber-800 dark:text-amber-300">ما خلصت</div>
                </div>
            </div>

            @if ($unfinished > 0)
                <div class="space-y-2 text-sm">
                    <div class="font-medium text-slate-700 dark:text-slate-300">وين تروح المهام اللي ما خلصت؟</div>
                    @if ($this->otherOpenSprints->isNotEmpty())
                        <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-800 p-3">
                            <input type="radio" wire:model.live="closeTarget" value="next" class="mt-0.5">
                            <span class="flex-1">
                                Sprint موجود
                                <select wire:model="nextSprintId" class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 px-2 py-1.5 text-sm">
                                    @foreach ($this->otherOpenSprints as $other)
                                        <option value="{{ $other->id }}">{{ $other->name }} ({{ $other->rangeLabel() }})</option>
                                    @endforeach
                                </select>
                            </span>
                        </label>
                    @endif
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-800 p-3">
                        <input type="radio" wire:model.live="closeTarget" value="new" class="mt-0.5">
                        <span class="flex-1">
                            Sprint جديد بنفس المدة يبدأ بعد هذا
                            <input type="text" wire:model="newSprintName" class="mt-1 block w-full rounded-lg border border-slate-300 dark:border-slate-700 px-2 py-1.5 text-sm">
                            <x-input-error for="newSprintName" />
                        </span>
                    </label>
                    <label class="flex items-start gap-2 rounded-lg border border-slate-200 dark:border-slate-800 p-3">
                        <input type="radio" wire:model.live="closeTarget" value="none" class="mt-0.5">
                        <span>ترجع بدون Sprint، وتواريخها تبقى زي ما هي</span>
                    </label>
                    @if ($closeTarget !== 'none')
                        <p class="text-xs text-slate-500 dark:text-slate-400">تواريخها تتظبط على فترة الـ Sprint الجديد بنفس القواعد، والتاريخ القديم ينحفظ في سجل كل مهمة.</p>
                    @endif
                </div>
            @endif

            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showClose', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">إنهاء الـ Sprint</x-button>
            </div>
        </form>
    </x-modal>

    <livewire:tasks.drawer />
</div>
