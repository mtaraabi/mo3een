@php
    $candidatesByProject = $this->candidates->groupBy('project_id');
    $selectedIds = collect($selected)->map(fn ($id) => (int) $id);
    $sprintByProject = $this->sprintTasks->groupBy('project_id');
@endphp

<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-line px-6 pt-5 pb-4 lg:px-8">
        <a href="{{ route('sprints.show', $sprint) }}" wire:navigate class="inline-flex items-center gap-1 text-meta text-fg-secondary transition-colors hover:text-fg">
            الـ Sprints <x-icon name="chevron-left" class="size-3.5 text-fg-muted" /> {{ $sprint->name }} <x-icon name="chevron-left" class="size-3.5 text-fg-muted" />
        </a>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
            <h1 class="text-xl font-semibold text-fg">تخطيط {{ $sprint->name }}</h1>
            <span class="inline-flex h-6 items-center rounded-md px-2 text-xs font-medium {{ $sprint->status->badgeClasses() }}">{{ $sprint->status->label() }}</span>
            <span class="inline-flex items-center gap-1.5 text-sm text-fg-secondary"><x-icon name="calendar" class="size-4 text-fg-muted" />{{ $sprint->rangeLabel() }}</span>
        </div>
        @if ($sprint->ends_on->isBefore(today()))
            <div class="mt-3 flex items-center gap-2 rounded-lg border border-rose-500/25 bg-rose-500/10 px-3 py-2 text-sm text-rose-800 dark:text-rose-200">
                <x-icon name="alert" class="size-4 shrink-0" />
                فترة هذا الـ Sprint انتهت {{ $sprint->ends_on->translatedFormat('j F') }}، فأي مهمة تنقل تاريخها بتصير متأخرة. الأفضل تنهيه وتخطط للي بعده، أو تعدّل تاريخ نهايته.
            </div>
        @endif
        <p class="mt-2 max-w-3xl text-meta text-fg-secondary">
            المهام اللي تاريخها داخل الفترة تبقى زي ما هي. اللي بدون تاريخ، أو تاريخها قديم، أو بعد النهاية، يصير تاريخها {{ $sprint->ends_on->translatedFormat('j F') }}، وتشوف التغييرات قبل التطبيق.
        </p>
    </div>

    <div class="grid flex-1 gap-0 lg:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Candidates --}}
        <section class="border-line px-6 py-4 lg:border-e lg:px-8">
            <div class="flex flex-wrap items-center gap-2">
                <x-dropdown width="w-64">
                    <x-slot:trigger>
                        <button type="button" @class(['chip', 'chip-on' => $projectIds !== []])>
                            <x-icon name="folder" class="size-4" />
                            @if ($projectIds === [])
                                كل المشاريع
                            @elseif (count($projectIds) === 1)
                                {{ $this->projects->firstWhere('id', $projectIds[0])?->name ?? 'مشروع' }}
                            @else
                                {{ count($projectIds) }} مشاريع
                            @endif
                            <x-icon name="chevron-down" class="!size-3.5 opacity-60" />
                        </button>
                    </x-slot:trigger>
                    <div x-on:click.stop class="max-h-72 overflow-y-auto">
                        <button type="button" wire:click="$set('projectIds', [])" class="flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm text-fg hover:bg-hover">كل المشاريع</button>
                        <div class="my-1 border-t border-line-soft"></div>
                        @foreach ($this->projects as $project)
                            <label wire:key="filter-project-{{ $project->id }}" class="flex h-8 cursor-pointer items-center gap-2 rounded-md px-2.5 text-sm text-fg hover:bg-hover">
                                <input type="checkbox" wire:model.live="projectIds" value="{{ $project->id }}" class="size-4 rounded border-line-strong accent-accent">
                                <span class="size-2 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                                <span class="truncate">{{ $project->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-dropdown>

                <select wire:model.live="assignee" class="field h-8 w-auto pe-8 text-meta font-medium text-fg-secondary">
                    <option value="">المكلف: الكل</option>
                    @foreach ($this->people as $person)
                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="only" class="field h-8 w-auto pe-8 text-meta font-medium text-fg-secondary">
                    <option value="">كل المهام المفتوحة</option>
                    <option value="overdue">المتأخرة</option>
                    <option value="undated">بدون تاريخ</option>
                    <option value="outside">تاريخها برا فترة الـ Sprint</option>
                </select>

                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute start-2.5 top-2 size-4 text-fg-muted" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="بحث" class="field h-8 w-44 ps-8 text-meta">
                </div>

                <span wire:loading class="text-xs text-fg-secondary">جاري التحديث…</span>
            </div>

            {{-- Selection bar --}}
            <div @class(['sticky top-0 z-10 -mx-6 mt-3 flex min-h-12 items-center gap-3 border-y px-6 py-2 backdrop-blur transition-colors lg:-mx-8 lg:px-8', 'border-selected-line bg-selected/95' => $selectedIds->isNotEmpty(), 'border-line-soft bg-canvas/95' => $selectedIds->isEmpty()])>
                @if ($selectedIds->isNotEmpty())
                    <span class="text-sm font-semibold text-selected-fg">تم تحديد {{ $selectedIds->count() }}</span>
                    <span class="text-xs text-fg-secondary">من {{ $this->candidates->count() }} مهمة متاحة</span>
                @else
                    <span class="text-sm text-fg-secondary">{{ $this->candidates->count() }} مهمة متاحة</span>
                @endif
                @if ($this->candidates->count() >= \App\Livewire\Sprints\Plan::CANDIDATE_LIMIT)
                    <span class="text-xs text-amber-700 dark:text-amber-400">يظهر أول {{ \App\Livewire\Sprints\Plan::CANDIDATE_LIMIT }}، استخدم الفلاتر</span>
                @endif
                <div class="ms-auto flex items-center gap-2">
                    @if ($selectedIds->isNotEmpty())
                        <x-button size="sm" variant="ghost" wire:click="$set('selected', [])">إلغاء التحديد</x-button>
                    @endif
                    <x-button size="sm" variant="primary" wire:click="reviewSelected" :disabled="$selectedIds->isEmpty()">
                        إضافة المحدد ({{ $selectedIds->count() }})
                    </x-button>
                </div>
            </div>

            {{-- Grouped by project --}}
            <div class="mt-2 space-y-3 pb-16">
                @forelse ($candidatesByProject as $projectId => $projectTasks)
                    @php
                        $project = $projectTasks->first()->project;
                        $allPicked = $projectTasks->every(fn ($task) => $selectedIds->contains($task->id));
                    @endphp
                    <div x-data="{ open: true }" wire:key="candidates-{{ $projectId }}" class="overflow-hidden rounded-xl border border-line bg-surface">
                        <div class="flex h-11 items-center gap-2 bg-subtle px-3">
                            <button type="button" @click="open = ! open" class="flex size-6 items-center justify-center rounded-md text-fg-muted transition-colors hover:bg-hover hover:text-fg" aria-label="طي">
                                <x-icon name="chevron-down" class="size-4 transition-transform duration-150" x-bind:class="! open && '-rotate-90 rtl:rotate-90'" />
                            </button>
                            <span class="size-2.5 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                            <span class="font-semibold text-fg">{{ $project->name }}</span>
                            <span class="rounded-md bg-soft px-1.5 text-xs font-medium tabular-nums text-fg-secondary">{{ $projectTasks->count() }}</span>
                            <button type="button" wire:click="selectProject({{ $projectId }})" class="ms-auto rounded-md px-2 py-1 text-xs font-medium text-accent transition-colors hover:bg-hover">
                                {{ $allPicked ? 'إلغاء تحديد الكل' : 'تحديد الكل' }}
                            </button>
                        </div>
                        <div x-show="open" class="divide-y divide-line-soft border-t border-line-soft">
                            @foreach ($projectTasks as $task)
                                @php
                                    $newDate = \App\Support\SprintPlanner::dueDateFor($sprint, $task->due_date);
                                    $dateChanges = $task->due_date?->toDateString() !== $newDate;
                                @endphp
                                <label wire:key="candidate-{{ $task->id }}" @class(['group/row flex min-h-12 cursor-pointer items-center gap-3 px-3 py-2 transition-colors', 'bg-selected/60' => $selectedIds->contains($task->id), 'hover:bg-hover' => ! $selectedIds->contains($task->id)])>
                                    <input type="checkbox" wire:model.live="selected" value="{{ $task->id }}" class="size-4 rounded border-line-strong accent-accent">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm font-medium text-fg">{{ $task->title }}</span>
                                        <span class="mt-0.5 flex items-center gap-2 text-xs text-fg-secondary">
                                            @if ($task->section)
                                                <span>{{ $task->section->name }}</span>
                                            @endif
                                            <x-status-badge :status="$task->status" class="!h-5 !px-1.5 !text-[11px]" />
                                        </span>
                                    </span>
                                    <x-avatars :users="$task->assignees" />
                                    <span class="w-28 text-end text-meta tabular-nums">
                                        @if ($dateChanges)
                                            <span @class(['text-xs text-fg-secondary', 'line-through decoration-fg-muted' => $task->due_date])>{{ $task->due_date ? $task->dueLabel() : 'بدون تاريخ' }}</span>
                                            <span class="mt-0.5 flex items-center justify-end gap-1 font-medium text-amber-700 dark:text-amber-300" title="بيتغير تاريخها عند الإضافة"><x-icon name="chevron-left" class="size-3" />{{ \Illuminate\Support\Carbon::parse($newDate)->translatedFormat('j F') }}</span>
                                        @else
                                            <span class="text-fg-secondary">{{ $task->dueLabel() }}</span>
                                        @endif
                                    </span>
                                    <button type="button" wire:click.prevent="addOne({{ $task->id }})" class="flex size-7 items-center justify-center rounded-md text-fg-muted opacity-0 transition hover:bg-hover-strong hover:text-accent group-hover/row:opacity-100 focus:opacity-100" title="أضفها للـ Sprint">
                                        <x-icon name="plus" class="size-4" />
                                    </button>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-line-strong p-8 text-center text-sm text-fg-secondary">
                        ما فيه مهام مفتوحة بهالفلاتر. المهام اللي في Sprint ثاني ما تظهر هنا.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- The sprint --}}
        <aside class="border-t border-line bg-sidebar px-5 py-5 lg:border-t-0">
            <div class="flex items-center gap-2">
                <h2 class="text-base font-semibold text-fg">في الـ Sprint</h2>
                <span class="rounded-md bg-surface px-1.5 text-xs font-medium tabular-nums text-fg-secondary">{{ $this->sprintTasks->count() }}</span>
            </div>

            @if ($this->workload->isNotEmpty())
                <div class="mt-3 rounded-lg border border-line bg-surface p-3">
                    <div class="mb-2.5 text-xs font-medium text-fg-secondary">الحِمل (مهام مفتوحة)</div>
                    <div class="space-y-1.5">
                        @php
                            $maxOpen = max(1, $this->workload->max('open'));
                        @endphp
                        @foreach ($this->workload as $row)
                            <div wire:key="load-{{ $row['user']?->id ?? 'none' }}" class="flex items-center gap-2 text-xs">
                                <span class="w-24 truncate text-fg">{{ $row['user']?->name ?? 'بدون مكلف' }}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-soft">
                                    <div @class(['h-full rounded-full', 'bg-rose-500' => $row['open'] >= 8, 'bg-primary-500' => $row['open'] < 8]) style="width: {{ round($row['open'] / $maxOpen * 100) }}%"></div>
                                </div>
                                <span class="w-5 text-end font-medium tabular-nums text-fg-secondary">{{ $row['open'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-3 space-y-3">
                @forelse ($sprintByProject as $projectId => $projectTasks)
                    <div wire:key="in-sprint-{{ $projectId }}">
                        <div class="mb-1 flex items-center gap-1.5 text-xs font-medium text-fg-secondary">
                            <span class="size-2 rounded-[3px] {{ $projectTasks->first()->project->color->dotClasses() }}"></span>
                            {{ $projectTasks->first()->project->name }}
                        </div>
                        <div class="space-y-1">
                            @foreach ($projectTasks as $task)
                                <div wire:key="in-sprint-task-{{ $task->id }}" class="group/row flex min-h-9 items-center gap-2 rounded-lg border border-line bg-surface px-2.5 text-sm">
                                    <span class="size-2 shrink-0 rounded-full {{ $task->status->dotClasses() }}" title="{{ $task->status->label() }}"></span>
                                    <span @class(['min-w-0 flex-1 truncate', 'text-fg-secondary line-through' => $task->isDone(), 'text-fg' => ! $task->isDone()])>{{ $task->title }}</span>
                                    <span class="text-xs tabular-nums text-fg-secondary">{{ $task->due_date?->translatedFormat('j F') }}</span>
                                    <button type="button" wire:click="removeFromSprint({{ $task->id }})" class="flex size-6 items-center justify-center rounded text-fg-muted opacity-0 transition hover:text-rose-600 group-hover/row:opacity-100 focus:opacity-100 dark:hover:text-rose-400" title="شيلها من الـ Sprint">
                                        <x-icon name="x" class="size-4" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-line-strong p-4 text-center text-xs text-fg-secondary">حدد مهام من القائمة واضغط "إضافة المحدد"</p>
                @endforelse
            </div>

            <a href="{{ route('sprints.show', $sprint) }}" wire:navigate class="mt-5 block">
                <x-button class="w-full">خلصت التخطيط، ودّني للـ Sprint</x-button>
            </a>
        </aside>
    </div>

    {{-- Date preview before adding --}}
    <x-modal name="showPreview" title="إضافة {{ $this->preview->count() }} مهمة إلى {{ $sprint->name }}" width="max-w-xl">
        @php
            $changing = $this->preview->where('changes', true);
            $keeping = $this->preview->where('changes', false);
        @endphp
        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-3 text-center">
                <div class="rounded-lg border border-line bg-subtle p-3">
                    <div class="text-xl font-semibold tabular-nums text-fg">{{ $keeping->count() }}</div>
                    <div class="text-xs text-fg-secondary">تاريخها يبقى زي ما هو</div>
                </div>
                <div class="rounded-lg border border-amber-500/20 bg-amber-500/10 p-3">
                    <div class="text-xl font-semibold tabular-nums text-amber-700 dark:text-amber-300">{{ $changing->count() }}</div>
                    <div class="text-xs text-amber-800 dark:text-amber-300">بيتغير تاريخها</div>
                </div>
            </div>

            @if ($changing->isNotEmpty())
                <div class="max-h-64 divide-y divide-line-soft overflow-y-auto rounded-lg border border-line">
                    @foreach ($changing as $row)
                        <div wire:key="preview-{{ $row['task']->id }}" class="flex items-center gap-3 px-3 py-2 text-sm">
                            <span class="min-w-0 flex-1 truncate">{{ $row['task']->title }}</span>
                            <span class="text-xs text-fg-secondary line-through decoration-fg-muted">{{ $row['from'] ? \Illuminate\Support\Carbon::parse($row['from'])->translatedFormat('j F') : 'بدون تاريخ' }}</span>
                            <span class="text-xs font-medium text-amber-700 dark:text-amber-300">← {{ \Illuminate\Support\Carbon::parse($row['to'])->translatedFormat('j F') }}</span>
                            <button type="button" wire:click="$set('selected', {{ json_encode($selectedIds->reject(fn ($id) => $id === $row['task']->id)->values()) }})" class="rounded p-0.5 text-fg-muted hover:text-rose-600 dark:hover:text-rose-400" title="لا تضيفها">
                                <x-icon name="x" class="size-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-fg-secondary">التاريخ القديم ينحفظ في سجل نشاط كل مهمة. اضغط × جنب أي مهمة ما تبي تضيفها.</p>
            @endif

            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showPreview', false)">إلغاء</x-button>
                <x-button variant="primary" wire:click="confirmAdd" :disabled="$this->preview->isEmpty()">تأكيد الإضافة</x-button>
            </div>
        </div>
    </x-modal>
</div>
