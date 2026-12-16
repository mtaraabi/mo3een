@php
    $progress = $sprint->progress();
    $percent = $progress['total'] > 0 ? round($progress['done'] / $progress['total'] * 100) : 0;
    $tasksByStatus = $this->tasks->groupBy(fn ($task) => $task->status->value);
    $editable = $this->editableProjects;
@endphp

<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-line px-6 pt-5 lg:px-8">
        <a href="{{ route('sprints.index') }}" wire:navigate class="inline-flex items-center gap-1 text-meta text-fg-secondary transition-colors hover:text-fg">
            الـ Sprints <x-icon name="chevron-left" class="size-3.5 text-fg-muted" />
        </a>

        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
            <h1 class="text-xl font-semibold text-fg">{{ $sprint->name }}</h1>
            <span class="inline-flex h-6 items-center rounded-md px-2 text-xs font-medium {{ $sprint->status->badgeClasses() }}">{{ $sprint->status->label() }}</span>

            <div class="ms-auto flex flex-wrap items-center gap-2">
                @if ($this->canManage && $sprint->isOpen())
                    <x-button size="sm" variant="ghost" wire:click="openEdit"><x-icon name="pencil" /> تعديل</x-button>
                    <a href="{{ route('sprints.plan', $sprint) }}" wire:navigate>
                        <x-button size="sm"><x-icon name="plus" /> إضافة مهام</x-button>
                    </a>
                    @if ($sprint->status === \App\Enums\SprintStatus::Planned)
                        <x-button size="sm" variant="primary" wire:click="start"><x-icon name="sun" /> بدء الـ Sprint</x-button>
                    @else
                        <x-button size="sm" variant="primary" wire:click="openClose"><x-icon name="check" /> إنهاء الـ Sprint</x-button>
                    @endif
                @endif
            </div>
        </div>

        @if ($sprint->goal)
            <p class="mt-1.5 text-sm text-fg-secondary"><span class="font-medium text-fg">الهدف:</span> {{ $sprint->goal }}</p>
        @endif

        @if ($sprint->isActive() && $sprint->ends_on->isBefore(today()) && $this->canManage)
            <div class="mt-3 flex items-center gap-2 rounded-lg border border-rose-500/25 bg-rose-500/10 px-3 py-2 text-sm text-rose-800 dark:text-rose-200">
                <x-icon name="alert" class="size-4 shrink-0" />
                فترة الـ Sprint خلصت. أنهِه عشان تنتقل المهام اللي ما خلصت للي بعده.
            </div>
        @endif

        {{-- At a glance: dates, time left, progress --}}
        @php
            $ended = $sprint->isActive() && $sprint->ends_on->isBefore(today());
        @endphp
        <div class="mt-4 grid gap-3 sm:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_minmax(0,2fr)]">
            <div class="rounded-lg border border-line bg-surface px-4 py-3">
                <div class="flex items-center gap-1.5 text-xs text-fg-secondary"><x-icon name="calendar" class="size-3.5 text-fg-muted" /> الفترة</div>
                <div class="mt-1 text-sm font-semibold text-fg">{{ $sprint->rangeLabel() }}</div>
            </div>
            <div class="rounded-lg border border-line bg-surface px-4 py-3">
                <div class="flex items-center gap-1.5 text-xs text-fg-secondary"><x-icon name="history" class="size-3.5 text-fg-muted" /> الوقت المتبقي</div>
                <div @class(['mt-1 text-sm font-semibold', 'text-rose-600 dark:text-rose-400' => $ended, 'text-fg' => ! $ended])>
                    {{ $sprint->isActive() ? $sprint->timeLeftLabel() : $sprint->status->label() }}
                </div>
            </div>
            <div class="rounded-lg border border-line bg-surface px-4 py-3">
                <div class="flex items-center justify-between gap-2 text-xs text-fg-secondary">
                    <span class="flex items-center gap-1.5"><x-icon name="check-circle" class="size-3.5 text-fg-muted" /> التقدم</span>
                    <span class="font-semibold tabular-nums text-fg">{{ $percent }}٪</span>
                </div>
                <div class="mt-2 h-2 overflow-hidden rounded-full bg-soft">
                    <div class="h-full rounded-full bg-emerald-500 transition-[width] duration-300" style="width: {{ $percent }}%"></div>
                </div>
                <div class="mt-1.5 text-xs tabular-nums text-fg-secondary">{{ $progress['done'] }} من {{ $progress['total'] }} مهام منتهية</div>
            </div>
        </div>

        @if ($sprint->status === \App\Enums\SprintStatus::Closed && $sprint->summary)
            <div class="mt-3 rounded-lg border border-emerald-500/25 bg-emerald-500/10 px-3 py-2 text-sm text-emerald-900 dark:text-emerald-200">
                انتهى {{ $sprint->closed_at->translatedFormat('j F') }}: انخطط {{ $sprint->summary['total'] }}، خلص {{ $sprint->summary['done'] }}
                @if ($sprint->summary['carried'] > 0)
                    ، وانتقل {{ $sprint->summary['carried'] }} إلى {{ $sprint->summary['next_sprint'] }}
                @endif
                @if ($sprint->summary['removed'] > 0)
                    ، وطلع {{ $sprint->summary['removed'] }} بدون Sprint
                @endif
            </div>
        @endif

        <div class="mt-3 flex items-end gap-6">
            <button type="button" wire:click="$set('tab', 'board')" @class(['tab', 'tab-on' => $tab === 'board'])>
                <x-icon name="board" /> Board
            </button>
            <button type="button" wire:click="$set('tab', 'people')" @class(['tab', 'tab-on' => $tab === 'people'])>
                <x-icon name="users" /> حسب الموظف
            </button>
        </div>
    </div>

    <div class="flex-1 px-6 py-5 lg:px-8">
        @if ($this->hiddenCount > 0)
            <p class="mb-3 flex items-center gap-1.5 text-xs text-fg-secondary">
                <x-icon name="lock" class="size-3.5" /> فيه {{ $this->hiddenCount }} مهام في مشاريع خاصة ما أنت عضو فيها، محسوبة في التقدم بس ما تظهر لك.
            </p>
        @endif

        @if ($this->tasks->isEmpty())
            <div class="rounded-xl border border-dashed border-line-strong p-10 text-center">
                <p class="font-medium text-fg">ما فيه مهام في هذا الـ Sprint</p>
                @if ($this->canManage && $sprint->isOpen())
                    <p class="mt-1 text-sm text-fg-secondary">اختر المهام من كل المشاريع، وتواريخها تتظبط تلقائياً على فترة الـ Sprint.</p>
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
                        <div wire:key="sprint-column-{{ $status->value }}" class="flex flex-col rounded-xl bg-sidebar p-3">
                            <div class="flex h-7 items-center gap-2 px-1 pb-1 text-sm font-semibold text-fg">
                                <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span>
                                {{ $status->label() }}
                                <span class="ms-auto text-meta font-medium tabular-nums text-fg-secondary">{{ $columnTasks->count() }}</span>
                            </div>
                            <div wire:sort="moveToStatus" wire:sort:group="sprint-board" wire:sort:group-id="{{ $status->value }}" class="mt-2 flex min-h-24 flex-1 flex-col gap-2">
                                @foreach ($columnTasks as $task)
                                    <div wire:key="sprint-card-{{ $task->id }}" @if ($editable[$task->project_id] ?? false) wire:sort:item="{{ $task->id }}" @endif
                                        wire:click="$dispatch('open-task', { id: {{ $task->id }} })"
                                        class="cursor-pointer rounded-lg border border-line bg-surface p-3 text-sm shadow-xs shadow-slate-900/[0.04] transition-[border-color,box-shadow] duration-150 hover:border-line-strong hover:shadow-sm dark:shadow-none">
                                        <div class="mb-1.5 flex items-center gap-1.5 text-xs text-fg-secondary">
                                            <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
                                            <span class="truncate">{{ $task->project->name }}</span>
                                        </div>
                                        <div @class(['leading-6 [overflow-wrap:anywhere]', 'text-fg-secondary line-through decoration-fg-muted' => $task->isDone(), 'font-medium text-fg' => ! $task->isDone()])>{{ $task->title }}</div>
                                        <div class="mt-2.5 flex min-h-6 flex-wrap items-center gap-x-2.5 gap-y-1.5 text-xs tabular-nums text-fg-secondary">
                                            @if ($task->due_date)
                                                <span @class(['flex items-center gap-1', 'rounded-md bg-rose-500/10 px-1.5 py-0.5 font-medium text-rose-600 dark:text-rose-300' => $task->isOverdue()]) @if ($task->isOverdue()) title="متأخرة" @endif><x-icon name="calendar" @class(['size-3.5', 'text-fg-muted' => ! $task->isOverdue()]) />{{ $task->dueLabel() }}</span>
                                            @endif
                                            @if ($task->priority !== \App\Enums\TaskPriority::Low)
                                                <x-icon name="flag" class="size-3.5 {{ $task->priority->textClasses() }}" />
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
                    <section wire:key="person-{{ $person['user']?->id ?? 'none' }}" class="overflow-hidden rounded-xl border border-line bg-surface">
                        <div class="flex items-center gap-3 border-b border-line-soft bg-subtle px-4 py-3">
                            @if ($person['user'])
                                <x-avatar :user="$person['user']" class="ring-0" />
                                <span class="font-semibold text-fg">{{ $person['user']->name }}</span>
                            @else
                                <span class="flex size-7 items-center justify-center rounded-full border border-dashed border-line-strong text-fg-muted"><x-icon name="user" class="size-4" /></span>
                                <span class="font-medium text-fg-secondary">بدون مكلف</span>
                            @endif
                            <div class="ms-auto flex w-48 items-center gap-2">
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-soft">
                                    <div class="h-full rounded-full bg-emerald-500" style="width: {{ $personPercent }}%"></div>
                                </div>
                                <span class="text-xs font-medium tabular-nums text-fg-secondary">{{ $person['done'] }}/{{ $person['tasks']->count() }}</span>
                            </div>
                        </div>
                        <div class="divide-y divide-line-soft">
                            @foreach ($person['tasks'] as $task)
                                <div wire:key="person-task-{{ $person['user']?->id ?? 'none' }}-{{ $task->id }}" class="group/row flex min-h-11 items-center gap-3 px-4 py-1.5 transition-colors hover:bg-hover">
                                    <x-status-badge :status="$task->status" />
                                    <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" @class(['min-w-0 flex-1 truncate text-start text-sm', 'text-fg-secondary line-through decoration-fg-muted' => $task->isDone(), 'font-medium text-fg hover:text-accent' => ! $task->isDone()])>{{ $task->title }}</button>
                                    <span class="hidden w-36 items-center gap-1.5 truncate text-xs text-fg-secondary sm:flex">
                                        <span class="size-2 shrink-0 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>
                                        <span class="truncate">{{ $task->project->name }}</span>
                                    </span>
                                    <span @class(['w-20 text-end text-meta', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
                                    @if ($this->canManage && $sprint->isOpen() && ($editable[$task->project_id] ?? false))
                                        <button type="button" wire:click="removeTask({{ $task->id }})" class="flex size-7 items-center justify-center rounded-md text-fg-muted opacity-0 transition hover:bg-rose-500/10 hover:text-rose-600 group-hover/row:opacity-100 focus:opacity-100 dark:hover:text-rose-400" title="شيلها من الـ Sprint">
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
                <input wire:model="name" id="name" type="text" class="field h-9">
                <x-input-error for="name" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="startsOn">البداية</x-input-label>
                    <input wire:model="startsOn" id="startsOn" type="date" class="field h-9">
                    <x-input-error for="startsOn" />
                </div>
                <div>
                    <x-input-label for="endsOn">النهاية</x-input-label>
                    <input wire:model="endsOn" id="endsOn" type="date" class="field h-9">
                    <x-input-error for="endsOn" />
                </div>
            </div>
            <p class="-mt-2 text-xs text-fg-secondary">تغيير التواريخ ما يغيّر تواريخ المهام اللي أضفتها قبل.</p>
            <div>
                <x-input-label for="goal">الهدف</x-input-label>
                <textarea wire:model="goal" id="goal" rows="2" class="field py-2 leading-6"></textarea>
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
                <div class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 p-3">
                    <div class="text-2xl font-semibold text-emerald-700 dark:text-emerald-400">{{ $progress['done'] }}</div>
                    <div class="text-xs text-emerald-800 dark:text-emerald-300">منتهية، تبقى في سجل هذا الـ Sprint</div>
                </div>
                <div class="rounded-lg border border-amber-500/20 bg-amber-500/10 p-3">
                    <div class="text-2xl font-semibold text-amber-700 dark:text-amber-400">{{ $unfinished }}</div>
                    <div class="text-xs text-amber-800 dark:text-amber-300">ما خلصت</div>
                </div>
            </div>

            @if ($unfinished > 0)
                <div class="space-y-2 text-sm">
                    <div class="font-medium text-fg">وين تروح المهام اللي ما خلصت؟</div>
                    @if ($this->otherOpenSprints->isNotEmpty())
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line p-3 transition-colors hover:bg-hover has-[:checked]:border-selected-line has-[:checked]:bg-selected">
                            <input type="radio" class="mt-1 accent-accent" wire:model.live="closeTarget" value="next">
                            <span class="flex-1">
                                Sprint موجود
                                <select wire:model="nextSprintId" class="field h-8 mt-1 block">
                                    @foreach ($this->otherOpenSprints as $other)
                                        <option value="{{ $other->id }}">{{ $other->name }} ({{ $other->rangeLabel() }})</option>
                                    @endforeach
                                </select>
                            </span>
                        </label>
                    @endif
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line p-3 transition-colors hover:bg-hover has-[:checked]:border-selected-line has-[:checked]:bg-selected">
                        <input type="radio" class="mt-1 accent-accent" wire:model.live="closeTarget" value="new">
                        <span class="flex-1">
                            Sprint جديد بنفس المدة يبدأ بعد هذا
                            <input type="text" wire:model="newSprintName" class="field h-8 mt-1 block">
                            <x-input-error for="newSprintName" />
                        </span>
                    </label>
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-line p-3 transition-colors hover:bg-hover has-[:checked]:border-selected-line has-[:checked]:bg-selected">
                        <input type="radio" class="mt-1 accent-accent" wire:model.live="closeTarget" value="none">
                        <span>ترجع بدون Sprint، وتواريخها تبقى زي ما هي</span>
                    </label>
                    @if ($closeTarget !== 'none')
                        <p class="text-xs text-fg-secondary">تواريخها تتظبط على فترة الـ Sprint الجديد بنفس القواعد، والتاريخ القديم ينحفظ في سجل كل مهمة.</p>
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
