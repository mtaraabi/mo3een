@php
    $days = $this->calendarDays;
    $tasksByDate = $this->calendarTasks;
    $isWeek = $calendarMode === 'week';
    $anchorMonth = $this->anchorDate->month;
    $weekdays = ['الأحد', 'الإثنين', 'الثلاثاء', 'الأربعاء', 'الخميس', 'الجمعة', 'السبت'];
    $weekdayInitials = ['ح', 'ن', 'ث', 'ر', 'خ', 'ج', 'س'];
    $monthLimit = 3;
    $sprint = $this->activeSprint;
@endphp

<div class="px-6 pb-16 lg:px-8">
    {{-- Calendar header: month/week switch, title, navigation --}}
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <div class="inline-flex h-8 items-center rounded-lg bg-soft p-0.5 text-meta font-medium">
            <button type="button" wire:click="setCalendarMode('month')"
                @class(['h-7 rounded-md px-3 transition-colors', 'bg-surface text-fg shadow-xs dark:bg-line' => ! $isWeek, 'text-fg-secondary hover:text-fg' => $isWeek])>شهري</button>
            <button type="button" wire:click="setCalendarMode('week')"
                @class(['h-7 rounded-md px-3 transition-colors', 'bg-surface text-fg shadow-xs dark:bg-line' => $isWeek, 'text-fg-secondary hover:text-fg' => ! $isWeek])>أسبوعي</button>
        </div>

        <h2 class="text-base font-semibold text-fg">{{ $this->calendarTitle }}</h2>

        @if ($sprint)
            <span class="inline-flex items-center gap-1.5 text-meta text-fg-secondary">
                <span class="h-[3px] w-4 rounded-full bg-sky-500"></span> أيام {{ $sprint->name }}
            </span>
        @endif

        <div class="ms-auto flex items-center gap-1">
            <x-button size="sm" wire:click="calendarToday">اليوم</x-button>
            <button type="button" wire:click="shiftCalendar(-1)" class="flex size-8 items-center justify-center rounded-lg text-fg-secondary transition-colors hover:bg-hover hover:text-fg" title="{{ $isWeek ? 'الأسبوع السابق' : 'الشهر السابق' }}" aria-label="السابق">
                <x-icon name="chevron-right" class="size-[18px]" />
            </button>
            <button type="button" wire:click="shiftCalendar(1)" class="flex size-8 items-center justify-center rounded-lg text-fg-secondary transition-colors hover:bg-hover hover:text-fg" title="{{ $isWeek ? 'الأسبوع التالي' : 'الشهر التالي' }}" aria-label="التالي">
                <x-icon name="chevron-left" class="size-[18px]" />
            </button>
        </div>
    </div>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <div class="min-w-0 flex-1 overflow-hidden rounded-xl border border-line bg-surface">
            {{-- Weekday names --}}
            <div @class(['grid-cols-7 border-b border-line bg-subtle text-center text-xs font-medium text-fg-secondary', 'hidden sm:grid' => $isWeek, 'grid' => ! $isWeek])>
                @foreach ($days as $index => $day)
                    @if ($index < 7)
                        <div @class(['py-2', 'bg-subtle' => in_array($index, [5, 6], true)])>
                            <span class="hidden sm:inline">{{ $weekdays[$index] }}</span>
                            <span class="sm:hidden">{{ $weekdayInitials[$index] }}</span>
                            @if ($isWeek)
                                <span @class(['ms-1 inline-flex size-6 items-center justify-center rounded-full', 'bg-action font-medium text-white' => $day->isToday(), 'text-fg' => ! $day->isToday()])>{{ $day->day }}</span>
                            @endif
                        </div>
                    @endif
                @endforeach
            </div>

            {{-- Days --}}
            <div @class(['grid', 'grid-cols-1 sm:grid-cols-7' => $isWeek, 'grid-cols-7' => ! $isWeek])>
                @foreach ($days as $day)
                    @php
                        $date = $day->toDateString();
                        $dayTasks = $tasksByDate->get($date, collect());
                        $shownTasks = $isWeek ? $dayTasks : $dayTasks->take($monthLimit);
                        $outsideMonth = ! $isWeek && $day->month !== $anchorMonth;
                    @endphp

                    <div wire:key="day-{{ $date }}" x-data="{ adding: false }"
                        @class([
                            'group/day flex flex-col border-line-soft p-1.5',
                            'border-b sm:border-b-0 sm:border-e sm:last:border-e-0 sm:min-h-[26rem]' => $isWeek,
                            'min-h-20 border-b border-e sm:min-h-28 [&:nth-child(7n)]:border-e-0' => ! $isWeek,
                            'border-t-[3px] border-t-sky-400 dark:border-t-sky-500' => $sprint?->covers($day),
                            'bg-selected/70' => $day->isToday(),
                            'bg-subtle' => ! $day->isToday() && in_array($day->dayOfWeek, [5, 6], true),
                            '[&>*]:opacity-55' => $outsideMonth,
                        ])>
                        <div class="flex items-center justify-between gap-1">
                            @if ($isWeek)
                                <span class="text-xs font-medium text-fg-secondary sm:hidden">{{ $weekdays[$day->dayOfWeek] }} {{ $day->translatedFormat('j F') }}</span>
                            @else
                                <span @class([
                                    'inline-flex size-6 items-center justify-center rounded-full text-xs font-medium tabular-nums',
                                    'bg-action text-white' => $day->isToday(),
                                    'text-fg-muted' => $outsideMonth && ! $day->isToday(),
                                    'text-fg-secondary' => ! $outsideMonth && ! $day->isToday(),
                                ])>{{ $day->day }}</span>
                            @endif

                            @if ($this->canCreate && ! $isWeek)
                                <button type="button" @click="adding = true; $nextTick(() => $refs.input.focus())"
                                    class="ms-auto flex size-6 items-center justify-center rounded-md text-fg-muted opacity-0 transition hover:bg-hover-strong hover:text-fg group-hover/day:opacity-100 focus:opacity-100"
                                    title="إضافة مهمة في {{ $day->translatedFormat('j F') }}" aria-label="إضافة مهمة">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            @endif
                        </div>

                        @if ($this->canCreate && $isWeek)
                            <input type="text" wire:model="quickAdd.date-{{ $date }}" wire:keydown.enter="addTask('date-{{ $date }}')"
                                placeholder="+ إضافة"
                                class="mt-1 h-8 w-full rounded-md border border-transparent bg-transparent px-2 text-xs placeholder:text-fg-secondary hover:border-line focus:border-accent focus:bg-input focus:outline-none">
                        @endif

                        <div @if ($this->canUpdate) wire:sort="moveToDate" wire:sort:group="calendar" wire:sort:group-id="{{ $date }}" @endif
                            @class(['mt-1 flex flex-1 flex-col', 'gap-1.5 min-h-10' => $isWeek, 'gap-1 min-h-6' => ! $isWeek])>
                            @foreach ($shownTasks as $task)
                                @include('livewire.projects.partials.calendar-task', ['task' => $task, 'compact' => ! $isWeek])
                            @endforeach
                        </div>

                        @if ($this->canCreate && ! $isWeek)
                            <input x-ref="input" type="text" x-cloak x-show="adding"
                                wire:model="quickAdd.date-{{ $date }}" wire:keydown.enter="addTask('date-{{ $date }}')"
                                @keydown.escape="adding = false" @blur="if (! $el.value) adding = false"
                                placeholder="مهمة جديدة…"
                                class="mt-1 h-7 w-full rounded-md border border-accent bg-input px-1.5 text-xs placeholder:text-fg-muted focus:outline-none">
                        @endif

                        @if (! $isWeek && $dayTasks->count() > $monthLimit)
                            <button type="button" wire:click="showWeekOf('{{ $date }}')" class="mt-1 rounded px-1 text-start text-xs font-medium text-fg-secondary hover:text-accent">
                                +{{ $dayTasks->count() - $monthLimit }} أخرى
                            </button>
                        @endif

                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tasks without a date --}}
        <aside class="w-full shrink-0 rounded-xl bg-sidebar p-3 lg:w-64">
            <div class="flex h-7 items-center gap-2 text-sm font-semibold text-fg">
                <x-icon name="calendar" class="size-4 text-fg-muted" />
                بدون تاريخ
                <span class="ms-auto text-meta font-medium tabular-nums text-fg-secondary">{{ $this->undatedTasks->count() }}</span>
            </div>
            @if ($this->canUpdate)
                <p class="mb-3 text-xs text-fg-secondary">اسحب المهمة لأي يوم عشان تحدد موعدها.</p>
            @endif
            <div @if ($this->canUpdate) wire:sort="moveToDate" wire:sort:group="calendar" wire:sort:group-id="none" @endif class="flex min-h-16 flex-col gap-1.5">
                @forelse ($this->undatedTasks as $task)
                    @include('livewire.projects.partials.calendar-task', ['task' => $task, 'compact' => false])
                @empty
                    <p class="py-4 text-center text-xs text-fg-secondary">كل المهام لها تاريخ</p>
                @endforelse
            </div>
        </aside>
    </div>
</div>
