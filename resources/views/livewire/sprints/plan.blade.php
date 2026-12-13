@php
    $candidatesByProject = $this->candidates->groupBy('project_id');
    $selectedIds = collect($selected)->map(fn ($id) => (int) $id);
    $sprintByProject = $this->sprintTasks->groupBy('project_id');
@endphp

<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-slate-200 dark:border-slate-800 px-6 pt-5 pb-4">
        <a href="{{ route('sprints.show', $sprint) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">
            <x-icon name="chevron-right" class="size-4" /> {{ $sprint->name }}
        </a>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-lg font-semibold text-slate-900 dark:text-slate-100">تخطيط {{ $sprint->name }}</h1>
            <span class="text-sm text-slate-500 dark:text-slate-400">{{ $sprint->rangeLabel() }}</span>
            <span class="rounded-full px-2 py-0.5 text-xs {{ $sprint->status->badgeClasses() }}">{{ $sprint->status->label() }}</span>
        </div>
        @if ($sprint->ends_on->isBefore(today()))
            <div class="mt-2 flex items-center gap-2 rounded-lg bg-rose-50 dark:bg-rose-500/10 px-3 py-2 text-sm text-rose-800 dark:text-rose-300">
                <x-icon name="alert" class="size-4" />
                فترة هذا الـ Sprint انتهت {{ $sprint->ends_on->translatedFormat('j F') }}، فأي مهمة تنقل تاريخها بتصير متأخرة. الأفضل تنهيه وتخطط للي بعده، أو تعدّل تاريخ نهايته.
            </div>
        @endif
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
            المهام اللي تاريخها داخل الفترة تبقى زي ما هي. اللي بدون تاريخ، أو تاريخها قديم، أو بعد النهاية، يصير تاريخها {{ $sprint->ends_on->translatedFormat('j F') }}، وتشوف التغييرات قبل التطبيق.
        </p>
    </div>

    <div class="grid flex-1 gap-0 lg:grid-cols-[minmax(0,1fr)_22rem]">
        {{-- Candidates --}}
        <section class="border-slate-200 dark:border-slate-800 px-6 py-4 lg:border-e">
            <div class="flex flex-wrap items-center gap-2">
                <x-dropdown width="w-64">
                    <x-slot:trigger>
                        <button type="button" @class(['inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs', 'border-primary-200 bg-primary-50 text-primary-700 dark:border-primary-500/40 dark:bg-primary-500/15 dark:text-primary-300' => $projectIds !== [], 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60' => $projectIds === []])>
                            <x-icon name="folder" class="size-4" />
                            @if ($projectIds === [])
                                كل المشاريع
                            @elseif (count($projectIds) === 1)
                                {{ $this->projects->firstWhere('id', $projectIds[0])?->name ?? 'مشروع' }}
                            @else
                                {{ count($projectIds) }} مشاريع
                            @endif
                            <x-icon name="chevron-down" class="size-3.5" />
                        </button>
                    </x-slot:trigger>
                    <div x-on:click.stop class="max-h-72 overflow-y-auto py-1">
                        <button type="button" wire:click="$set('projectIds', [])" class="flex w-full items-center gap-2 px-3 py-1.5 text-start text-sm hover:bg-slate-50 dark:hover:bg-slate-800/60">كل المشاريع</button>
                        <div class="my-1 border-t border-slate-100 dark:border-slate-800/70"></div>
                        @foreach ($this->projects as $project)
                            <label wire:key="filter-project-{{ $project->id }}" class="flex cursor-pointer items-center gap-2 px-3 py-1.5 text-sm hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                <input type="checkbox" wire:model.live="projectIds" value="{{ $project->id }}" class="rounded border-slate-300 dark:border-slate-700">
                                <span class="size-2 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                                <span class="truncate">{{ $project->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-dropdown>

                <select wire:model.live="assignee" class="h-8 rounded-lg border border-slate-200 dark:border-slate-800 px-2 text-xs text-slate-600 dark:text-slate-400">
                    <option value="">المكلف: الكل</option>
                    @foreach ($this->people as $person)
                        <option value="{{ $person->id }}">{{ $person->name }}</option>
                    @endforeach
                </select>

                <select wire:model.live="only" class="h-8 rounded-lg border border-slate-200 dark:border-slate-800 px-2 text-xs text-slate-600 dark:text-slate-400">
                    <option value="">كل المهام المفتوحة</option>
                    <option value="overdue">المتأخرة</option>
                    <option value="undated">بدون تاريخ</option>
                    <option value="outside">تاريخها برا فترة الـ Sprint</option>
                </select>

                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute start-2 top-2 size-4 text-slate-400 dark:text-slate-500" />
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="بحث" class="h-8 w-40 rounded-lg border border-slate-200 dark:border-slate-800 ps-7 pe-2 text-xs focus:border-slate-400 dark:focus:border-slate-500 focus:outline-none">
                </div>

                <span wire:loading class="text-xs text-slate-400 dark:text-slate-500">جاري التحديث…</span>
            </div>

            {{-- Selection bar --}}
            <div class="sticky top-0 z-10 -mx-6 mt-3 flex items-center gap-3 border-y border-slate-100 dark:border-slate-800/70 bg-white/95 dark:bg-slate-950/95 px-6 py-2 backdrop-blur">
                <span class="text-sm text-slate-600 dark:text-slate-400">{{ $this->candidates->count() }} مهمة متاحة</span>
                @if ($this->candidates->count() >= \App\Livewire\Sprints\Plan::CANDIDATE_LIMIT)
                    <span class="text-xs text-amber-700 dark:text-amber-400">يظهر أول {{ \App\Livewire\Sprints\Plan::CANDIDATE_LIMIT }}، استخدم الفلاتر</span>
                @endif
                <div class="ms-auto flex items-center gap-2">
                    @if ($selectedIds->isNotEmpty())
                        <button type="button" wire:click="$set('selected', [])" class="text-xs text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">إلغاء التحديد</button>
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
                    <div x-data="{ open: true }" wire:key="candidates-{{ $projectId }}" class="rounded-xl border border-slate-200 dark:border-slate-800">
                        <div class="flex items-center gap-2 px-3 py-2">
                            <button type="button" @click="open = ! open" class="rounded p-0.5 text-slate-400 dark:text-slate-500 hover:text-slate-700 dark:hover:text-slate-200" aria-label="طي">
                                <x-icon name="chevron-down" class="size-4 transition" x-bind:class="! open && '-rotate-90 rtl:rotate-90'" />
                            </button>
                            <span class="size-2.5 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                            <span class="font-medium text-slate-800 dark:text-slate-200">{{ $project->name }}</span>
                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ $projectTasks->count() }}</span>
                            <button type="button" wire:click="selectProject({{ $projectId }})" class="ms-auto text-xs text-slate-500 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-100">
                                {{ $allPicked ? 'إلغاء تحديد الكل' : 'تحديد الكل' }}
                            </button>
                        </div>
                        <div x-show="open" class="divide-y divide-slate-100 dark:divide-slate-800/70 border-t border-slate-100 dark:border-slate-800/70">
                            @foreach ($projectTasks as $task)
                                @php
                                    $newDate = \App\Support\SprintPlanner::dueDateFor($sprint, $task->due_date);
                                    $dateChanges = $task->due_date?->toDateString() !== $newDate;
                                @endphp
                                <label wire:key="candidate-{{ $task->id }}" class="group/row flex cursor-pointer items-center gap-3 px-3 py-2 hover:bg-slate-50/80 dark:hover:bg-slate-800/40">
                                    <input type="checkbox" wire:model.live="selected" value="{{ $task->id }}" class="rounded border-slate-300 dark:border-slate-700">
                                    <span class="min-w-0 flex-1">
                                        <span class="block truncate text-sm text-slate-800 dark:text-slate-200">{{ $task->title }}</span>
                                        <span class="flex items-center gap-2 text-[11px] text-slate-400 dark:text-slate-500">
                                            @if ($task->section)
                                                <span>{{ $task->section->name }}</span>
                                            @endif
                                            <x-status-badge :status="$task->status" class="!px-1.5 !py-0 !text-[10px]" />
                                        </span>
                                    </span>
                                    <x-avatars :users="$task->assignees" />
                                    <span class="w-28 text-end text-xs">
                                        @if ($dateChanges)
                                            <span @class(['text-slate-400 dark:text-slate-500', 'line-through' => $task->due_date])>{{ $task->due_date ? $task->dueLabel() : 'بدون تاريخ' }}</span>
                                            <span class="block text-amber-700 dark:text-amber-400">← {{ \Illuminate\Support\Carbon::parse($newDate)->translatedFormat('j F') }}</span>
                                        @else
                                            <span class="text-slate-600 dark:text-slate-400">{{ $task->dueLabel() }}</span>
                                        @endif
                                    </span>
                                    <button type="button" wire:click.prevent="addOne({{ $task->id }})" class="rounded p-1 text-slate-300 dark:text-slate-600 opacity-0 hover:bg-slate-200 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200 group-hover/row:opacity-100" title="أضفها للـ Sprint">
                                        <x-icon name="plus" class="size-4" />
                                    </button>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 dark:border-slate-700 p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        ما فيه مهام مفتوحة بهالفلاتر. المهام اللي في Sprint ثاني ما تظهر هنا.
                    </div>
                @endforelse
            </div>
        </section>

        {{-- The sprint --}}
        <aside class="bg-slate-50/60 dark:bg-slate-900/40 px-5 py-4">
            <div class="flex items-center gap-2">
                <h2 class="font-semibold text-slate-900 dark:text-slate-100">في الـ Sprint</h2>
                <span class="text-sm text-slate-400 dark:text-slate-500">{{ $this->sprintTasks->count() }}</span>
            </div>

            @if ($this->workload->isNotEmpty())
                <div class="mt-3 rounded-lg bg-white dark:bg-slate-900 p-3">
                    <div class="mb-2 text-xs font-medium text-slate-500 dark:text-slate-400">الحِمل (مهام مفتوحة)</div>
                    <div class="space-y-1.5">
                        @php
                            $maxOpen = max(1, $this->workload->max('open'));
                        @endphp
                        @foreach ($this->workload as $row)
                            <div wire:key="load-{{ $row['user']?->id ?? 'none' }}" class="flex items-center gap-2 text-xs">
                                <span class="w-24 truncate text-slate-700 dark:text-slate-300">{{ $row['user']?->name ?? 'بدون مكلف' }}</span>
                                <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div @class(['h-full rounded-full', 'bg-rose-400' => $row['open'] >= 8, 'bg-sky-500' => $row['open'] < 8]) style="width: {{ round($row['open'] / $maxOpen * 100) }}%"></div>
                                </div>
                                <span class="w-5 text-end text-slate-600 dark:text-slate-400">{{ $row['open'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-3 space-y-3">
                @forelse ($sprintByProject as $projectId => $projectTasks)
                    <div wire:key="in-sprint-{{ $projectId }}">
                        <div class="mb-1 flex items-center gap-1.5 text-xs font-medium text-slate-600 dark:text-slate-400">
                            <span class="size-2 rounded-[3px] {{ $projectTasks->first()->project->color->dotClasses() }}"></span>
                            {{ $projectTasks->first()->project->name }}
                        </div>
                        <div class="space-y-1">
                            @foreach ($projectTasks as $task)
                                <div wire:key="in-sprint-task-{{ $task->id }}" class="group/row flex items-center gap-2 rounded-lg bg-white dark:bg-slate-900 px-2.5 py-1.5 text-sm">
                                    <span class="size-2 shrink-0 rounded-full {{ $task->status->dotClasses() }}" title="{{ $task->status->label() }}"></span>
                                    <span @class(['min-w-0 flex-1 truncate', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone()])>{{ $task->title }}</span>
                                    <span class="text-[11px] text-slate-400 dark:text-slate-500">{{ $task->due_date?->translatedFormat('j F') }}</span>
                                    <button type="button" wire:click="removeFromSprint({{ $task->id }})" class="rounded p-0.5 text-slate-300 dark:text-slate-600 opacity-0 hover:text-rose-600 dark:hover:text-rose-400 group-hover/row:opacity-100" title="شيلها من الـ Sprint">
                                        <x-icon name="x" class="size-4" />
                                    </button>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <p class="rounded-lg border border-dashed border-slate-300 dark:border-slate-700 p-4 text-center text-xs text-slate-500 dark:text-slate-400">حدد مهام من القائمة واضغط "إضافة المحدد"</p>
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
                <div class="rounded-lg bg-slate-50 dark:bg-slate-900/60 p-3">
                    <div class="text-xl font-semibold text-slate-800 dark:text-slate-200">{{ $keeping->count() }}</div>
                    <div class="text-xs text-slate-500 dark:text-slate-400">تاريخها يبقى زي ما هو</div>
                </div>
                <div class="rounded-lg bg-amber-50 dark:bg-amber-500/10 p-3">
                    <div class="text-xl font-semibold text-amber-700 dark:text-amber-400">{{ $changing->count() }}</div>
                    <div class="text-xs text-amber-800 dark:text-amber-300">بيتغير تاريخها</div>
                </div>
            </div>

            @if ($changing->isNotEmpty())
                <div class="max-h-64 divide-y divide-slate-100 dark:divide-slate-800/70 overflow-y-auto rounded-lg border border-slate-200 dark:border-slate-800">
                    @foreach ($changing as $row)
                        <div wire:key="preview-{{ $row['task']->id }}" class="flex items-center gap-3 px-3 py-2 text-sm">
                            <span class="min-w-0 flex-1 truncate">{{ $row['task']->title }}</span>
                            <span class="text-xs text-slate-400 dark:text-slate-500">{{ $row['from'] ? \Illuminate\Support\Carbon::parse($row['from'])->translatedFormat('j F') : 'بدون تاريخ' }}</span>
                            <span class="text-xs text-amber-700 dark:text-amber-400">← {{ \Illuminate\Support\Carbon::parse($row['to'])->translatedFormat('j F') }}</span>
                            <button type="button" wire:click="$set('selected', {{ json_encode($selectedIds->reject(fn ($id) => $id === $row['task']->id)->values()) }})" class="rounded p-0.5 text-slate-400 dark:text-slate-500 hover:text-rose-600 dark:hover:text-rose-400" title="لا تضيفها">
                                <x-icon name="x" class="size-4" />
                            </button>
                        </div>
                    @endforeach
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">التاريخ القديم ينحفظ في سجل نشاط كل مهمة. اضغط × جنب أي مهمة ما تبي تضيفها.</p>
            @endif

            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showPreview', false)">إلغاء</x-button>
                <x-button variant="primary" wire:click="confirmAdd" :disabled="$this->preview->isEmpty()">تأكيد الإضافة</x-button>
            </div>
        </div>
    </x-modal>
</div>
