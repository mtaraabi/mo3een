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

<div class="px-6 pb-16">
    {{-- Calendar header: month/week switch, title, navigation --}}
    <div class="mb-3 flex flex-wrap items-center gap-3">
        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-xs">
            <button type="button" wire:click="setCalendarMode('month')"
                @class(['rounded-md px-3 py-1.5', 'bg-white font-medium text-slate-900 shadow-sm' => ! $isWeek, 'text-slate-500 hover:text-slate-800' => $isWeek])>شهري</button>
            <button type="button" wire:click="setCalendarMode('week')"
                @class(['rounded-md px-3 py-1.5', 'bg-white font-medium text-slate-900 shadow-sm' => $isWeek, 'text-slate-500 hover:text-slate-800' => ! $isWeek])>أسبوعي</button>
        </div>

        <h2 class="text-base font-semibold text-slate-900">{{ $this->calendarTitle }}</h2>

        @if ($sprint)
            <span class="inline-flex items-center gap-1.5 text-xs text-slate-500">
                <span class="h-1 w-4 rounded-full bg-sky-500"></span> أيام {{ $sprint->name }}
            </span>
        @endif

        <div class="ms-auto flex items-center gap-1">
            <x-button size="sm" wire:click="calendarToday">اليوم</x-button>
            <button type="button" wire:click="shiftCalendar(-1)" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="{{ $isWeek ? 'الأسبوع السابق' : 'الشهر السابق' }}" aria-label="السابق">
                <x-icon name="chevron-right" class="size-5" />
            </button>
            <button type="button" wire:click="shiftCalendar(1)" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-800" title="{{ $isWeek ? 'الأسبوع التالي' : 'الشهر التالي' }}" aria-label="التالي">
                <x-icon name="chevron-left" class="size-5" />
            </button>
        </div>
    </div>

    <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
        <div class="min-w-0 flex-1 overflow-hidden rounded-xl border border-slate-200">
            {{-- Weekday names --}}
            <div @class(['grid-cols-7 border-b border-slate-200 bg-slate-50 text-center text-xs text-slate-500', 'hidden sm:grid' => $isWeek, 'grid' => ! $isWeek])>
                @foreach ($days as $index => $day)
                    @if ($index < 7)
                        <div class="py-2">
                            <span class="hidden sm:inline">{{ $weekdays[$index] }}</span>
                            <span class="sm:hidden">{{ $weekdayInitials[$index] }}</span>
                            @if ($isWeek)
                                <span @class(['ms-1 inline-flex size-6 items-center justify-center rounded-full', 'bg-slate-900 font-medium text-white' => $day->isToday(), 'text-slate-700' => ! $day->isToday()])>{{ $day->day }}</span>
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
                            'group/day flex flex-col border-slate-100 p-1.5',
                            'border-b sm:border-b-0 sm:border-e sm:last:border-e-0 sm:min-h-[26rem]' => $isWeek,
                            'min-h-20 border-b border-e sm:min-h-28 [&:nth-child(7n)]:border-e-0' => ! $isWeek,
                            'border-t-[3px] border-t-sky-400' => $sprint?->covers($day),
                            'bg-sky-50/50' => $day->isToday(),
                            'bg-slate-50/70' => ! $day->isToday() && ($outsideMonth || in_array($day->dayOfWeek, [5, 6], true)),
                        ])>
                        <div class="flex items-center justify-between gap-1">
                            @if ($isWeek)
                                <span class="text-xs font-medium text-slate-600 sm:hidden">{{ $weekdays[$day->dayOfWeek] }} {{ $day->translatedFormat('j F') }}</span>
                            @else
                                <span @class([
                                    'inline-flex size-6 items-center justify-center rounded-full text-xs',
                                    'bg-slate-900 font-medium text-white' => $day->isToday(),
                                    'text-slate-400' => $outsideMonth && ! $day->isToday(),
                                    'text-slate-700' => ! $outsideMonth && ! $day->isToday(),
                                ])>{{ $day->day }}</span>
                            @endif

                            @if ($this->canCreate && ! $isWeek)
                                <button type="button" @click="adding = true; $nextTick(() => $refs.input.focus())"
                                    class="ms-auto rounded p-0.5 text-slate-400 opacity-0 hover:bg-slate-200 hover:text-slate-700 group-hover/day:opacity-100 focus:opacity-100"
                                    title="إضافة مهمة في {{ $day->translatedFormat('j F') }}" aria-label="إضافة مهمة">
                                    <x-icon name="plus" class="size-4" />
                                </button>
                            @endif
                        </div>

                        @if ($this->canCreate && $isWeek)
                            <input type="text" wire:model="quickAdd.date-{{ $date }}" wire:keydown.enter="addTask('date-{{ $date }}')"
                                placeholder="+ إضافة"
                                class="mt-1 w-full rounded border border-transparent bg-transparent px-1.5 py-1 text-xs placeholder:text-slate-400 hover:border-slate-200 focus:border-slate-300 focus:bg-white focus:outline-none">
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
                                class="mt-1 w-full rounded border border-slate-300 bg-white px-1.5 py-1 text-xs placeholder:text-slate-400 focus:outline-none">
                        @endif

                        @if (! $isWeek && $dayTasks->count() > $monthLimit)
                            <button type="button" wire:click="showWeekOf('{{ $date }}')" class="mt-1 px-1 text-start text-[11px] text-slate-500 hover:text-slate-900">
                                +{{ $dayTasks->count() - $monthLimit }} أخرى
                            </button>
                        @endif

                    </div>
                @endforeach
            </div>
        </div>

        {{-- Tasks without a date --}}
        <aside class="w-full shrink-0 rounded-xl bg-slate-50 p-3 lg:w-60">
            <div class="mb-1 flex items-center gap-2 text-sm font-medium text-slate-700">
                <x-icon name="calendar" class="size-4 text-slate-400" />
                بدون تاريخ
                <span class="font-normal text-slate-400">{{ $this->undatedTasks->count() }}</span>
            </div>
            @if ($this->canUpdate)
                <p class="mb-2 text-[11px] text-slate-500">اسحب المهمة لأي يوم عشان تحدد موعدها.</p>
            @endif
            <div @if ($this->canUpdate) wire:sort="moveToDate" wire:sort:group="calendar" wire:sort:group-id="none" @endif class="flex min-h-16 flex-col gap-1.5">
                @forelse ($this->undatedTasks as $task)
                    @include('livewire.projects.partials.calendar-task', ['task' => $task, 'compact' => false])
                @empty
                    <p class="py-3 text-center text-xs text-slate-400">كل المهام لها تاريخ</p>
                @endforelse
            </div>
        </aside>
    </div>
</div>
