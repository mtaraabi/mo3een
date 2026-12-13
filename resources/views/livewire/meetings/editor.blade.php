@php
    $project = $meeting->project;
    $usersById = $this->members->keyBy('id');
    $sectionsById = $project->sections->keyBy('id');
    $sampleHandle = '@'.($this->members->first()?->mentionHandle() ?? 'اسم');
    $sampleSection = '#'.str_replace(' ', '_', $project->sections->first()?->name ?? 'قسم');
    $placeholder = "تعديل صفحة الدفع {$sampleHandle} الخميس\n{$sampleSection} تحسين شاشة الحجز {$sampleHandle} 15/12\nملاحظة: العميل طلب عرض سعر جديد";
@endphp

<div class="mx-auto max-w-6xl px-6 py-6">
    <a href="{{ route('meetings.index') }}" wire:navigate class="mb-3 inline-flex items-center gap-1 text-sm text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">
        <x-icon name="chevron-right" class="size-4" /> الاجتماعات
    </a>

    <div class="flex flex-wrap items-start gap-3">
        <div class="flex-1">
            <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ $meeting->title }}</h1>
            <div class="mt-1 flex items-center gap-1.5 text-sm text-slate-500 dark:text-slate-400">
                <span class="size-2 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                <a href="{{ route('projects.show', $project) }}" wire:navigate class="hover:underline">{{ $project->name }}</a>
                · {{ $meeting->held_on->translatedFormat('l j F Y') }}
            </div>
        </div>
        @if ($this->canEdit)
            <x-button variant="ghost" size="sm" wire:click="deleteDraft" wire:confirm="تحذف مسودة الاجتماع؟" data-confirm-button="حذف المسودة">حذف المسودة</x-button>
            <x-button variant="primary" wire:click="finish" wire:confirm="تنهي الاجتماع وتنشئ المهام؟" data-confirm-text="البنود بتتحول لمهام في المشروع." data-confirm-button="إنهاء وإنشاء المهام">
                <x-icon name="check" class="size-4" /> إنهاء وإنشاء المهام
            </x-button>
        @elseif ($meeting->isFinished())
            <span class="rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-3 py-1 text-sm text-emerald-700 dark:text-emerald-400">انتهى {{ $meeting->finished_at->diffForHumans() }}</span>
        @endif
    </div>

    {{-- Attendees --}}
    <div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
        <span class="text-slate-500 dark:text-slate-400">الحضور:</span>
        @foreach ($this->members as $member)
            @php
                $attending = $meeting->attendees->contains('id', $member->id);
            @endphp
            @if ($this->canEdit)
                <button type="button" wire:click="toggleAttendee({{ $member->id }})" wire:key="attendee-{{ $member->id }}"
                    @class(['inline-flex items-center gap-1.5 rounded-full border py-0.5 ps-0.5 pe-2.5 text-xs', 'border-primary-200 bg-primary-50 text-primary-700 dark:border-primary-500/40 dark:bg-primary-500/15 dark:text-primary-300' => $attending, 'border-slate-200 dark:border-slate-800 text-slate-500 dark:text-slate-400 hover:border-slate-400 dark:hover:border-slate-500' => ! $attending])>
                    <x-avatar :user="$member" size="sm" class="ring-0" /> {{ $member->name }}
                </button>
            @elseif ($attending)
                <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 dark:border-slate-800 py-0.5 ps-0.5 pe-2.5 text-xs"><x-avatar :user="$member" size="sm" class="ring-0" /> {{ $member->name }}</span>
            @endif
        @endforeach
    </div>

    {{-- Previous meeting --}}
    @if ($this->previousMeeting && ! $meeting->isFinished())
        @php
            $previousTasks = $this->previousMeeting->tasks;
            $doneCount = $previousTasks->filter->isDone()->count();
            $lateCount = $previousTasks->filter->isOverdue()->count();
        @endphp
        <div x-data="{ open: false }" class="mt-4 rounded-xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 px-4 py-3 text-sm text-amber-900 dark:text-amber-200">
            <button type="button" @click="open = ! open" class="flex w-full items-center gap-2 text-start">
                <x-icon name="history" class="size-4" />
                <span>
                    من الاجتماع السابق ({{ $this->previousMeeting->held_on->translatedFormat('j F') }}): {{ $previousTasks->count() }} بنود، {{ $doneCount }} منتهية
                    @if ($lateCount > 0)
                        ، <span class="font-semibold text-rose-700 dark:text-rose-400">{{ $lateCount }} متأخرة</span>
                    @endif
                </span>
                <span class="ms-auto text-xs underline">عرض</span>
            </button>
            <div x-cloak x-show="open" class="mt-3 space-y-1.5 border-t border-amber-200 dark:border-amber-500/30 pt-3">
                @foreach ($previousTasks as $task)
                    <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" wire:key="previous-{{ $task->id }}" class="flex w-full items-center gap-2 text-start hover:underline">
                        <x-status-badge :status="$task->status" />
                        <span @class(['flex-1', 'line-through opacity-60' => $task->isDone()])>{{ $task->title }}</span>
                        <span @class(['text-xs', 'text-rose-700 dark:text-rose-400' => $task->isOverdue()])>{{ $task->dueLabel() }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    @if ($meeting->isFinished())
        {{-- Minutes --}}
        <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_18rem]">
            <div>
                <h2 class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-300">المهام اللي طلعت من الاجتماع</h2>
                <div class="divide-y divide-slate-100 dark:divide-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-800">
                    @forelse ($meeting->tasks()->with('assignees')->get() as $task)
                        <button type="button" wire:click="$dispatch('open-task', { id: {{ $task->id }} })" wire:key="minute-task-{{ $task->id }}" class="flex w-full items-center gap-3 px-4 py-2.5 text-start hover:bg-slate-50 dark:hover:bg-slate-800/60">
                            <x-status-badge :status="$task->status" />
                            <span @class(['min-w-0 flex-1 truncate text-sm', 'text-slate-400 dark:text-slate-500 line-through' => $task->isDone()])>{{ $task->title }}</span>
                            <x-avatars :users="$task->assignees" />
                            <span @class(['w-20 text-end text-xs', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-500 dark:text-slate-400' => ! $task->isOverdue()])>{{ $task->dueLabel() }}</span>
                        </button>
                    @empty
                        <p class="p-4 text-sm text-slate-500 dark:text-slate-400">ما طلعت مهام من هذا الاجتماع.</p>
                    @endforelse
                </div>
            </div>
            <div>
                <h2 class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-300">ملاحظات المحضر</h2>
                <div class="rounded-xl border border-slate-200 dark:border-slate-800 p-4 text-sm leading-7 text-slate-700 dark:text-slate-300">
                    @if ($meeting->notes)
                        <ul class="list-disc space-y-1 ps-4">
                            @foreach (explode("\n", $meeting->notes) as $note)
                                <li>{{ $note }}</li>
                            @endforeach
                        </ul>
                    @else
                        <span class="text-slate-400 dark:text-slate-500">ما فيه ملاحظات.</span>
                    @endif
                </div>
            </div>
        </div>
    @else
        {{-- Editor + live preview --}}
        <div class="mt-6 grid gap-4 lg:grid-cols-2">
            <div class="flex flex-col rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="border-b border-slate-100 dark:border-slate-800/70 px-4 py-2 text-xs text-slate-500 dark:text-slate-400">البنود — كل سطر مهمة</div>
                <textarea wire:model.live.debounce.600ms="rawNotes" @disabled(! $this->canEdit) rows="14" autofocus
                    placeholder="{{ $placeholder }}"
                    class="min-h-80 flex-1 resize-y rounded-b-xl px-4 py-3 text-sm leading-8 focus:outline-none"></textarea>
            </div>

            <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 p-4">
                <div class="mb-2 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                    <span>تصير مهام في {{ $project->name }}</span>
                    <span wire:loading wire:target="rawNotes">يحدّث…</span>
                </div>

                <div class="space-y-2">
                    @forelse ($this->preview['tasks'] as $item)
                        @php
                            $hasProblem = $item['title'] === '' || $item['assignee_ids'] === [] || $item['due_date'] === null || $item['unknown_mentions'] !== [] || $item['unknown_section'];
                        @endphp
                        <div wire:key="preview-{{ $item['line'] }}" @class(['rounded-lg border bg-white dark:bg-slate-900 px-3 py-2', 'border-amber-300 dark:border-amber-500/50' => $hasProblem, 'border-slate-200 dark:border-slate-800' => ! $hasProblem])>
                            <div class="flex items-center gap-2">
                                <span class="flex -space-x-1.5 space-x-reverse">
                                    @foreach ($item['assignee_ids'] as $index => $userId)
                                        @if ($usersById->has($userId))
                                            <x-avatar :user="$usersById[$userId]" size="sm" />
                                        @endif
                                    @endforeach
                                </span>
                                <span class="min-w-0 flex-1 truncate text-sm text-slate-800 dark:text-slate-200">{{ $item['title'] ?: '(بدون عنوان)' }}</span>
                                @if ($item['section_id'] && $sectionsById->has($item['section_id']))
                                    <span class="rounded-full px-2 py-0.5 text-[11px] {{ $sectionsById[$item['section_id']]->color->tagClasses() }}">{{ $sectionsById[$item['section_id']]->name }}</span>
                                @endif
                                <span @class(['text-xs', 'text-amber-700 dark:text-amber-400' => ! $item['due_date'], 'text-slate-500 dark:text-slate-400' => $item['due_date']])>
                                    {{ $item['due_date'] ? \Illuminate\Support\Carbon::parse($item['due_date'])->translatedFormat('l j F') : 'بدون تاريخ' }}
                                </span>
                            </div>
                            @if ($item['unknown_mentions'] !== [] || $item['unknown_section'] || $item['assignee_ids'] === [])
                                <div class="mt-1 text-[11px] text-amber-700 dark:text-amber-400">
                                    @if ($item['unknown_mentions'] !== [])
                                        ما لقيت: {{ collect($item['unknown_mentions'])->map(fn ($handle) => '@'.$handle)->implode('، ') }} (لازم يكون عضو في المشروع).
                                    @elseif ($item['assignee_ids'] === [])
                                        ما فيه مكلف.
                                    @endif
                                    @if ($item['unknown_section'])
                                        ما فيه قسم اسمه "{{ $item['unknown_section'] }}"، بتروح لأول قسم.
                                    @endif
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="rounded-lg border border-dashed border-slate-300 dark:border-slate-700 p-4 text-sm text-slate-500 dark:text-slate-400">ابدأ تكتب على اليمين وبتشوف المهام هنا.</p>
                    @endforelse

                    @foreach ($this->preview['notes'] as $index => $note)
                        <div wire:key="preview-note-{{ $index }}" class="flex items-center gap-2 px-1 text-xs text-slate-500 dark:text-slate-400">
                            <x-icon name="document" class="size-4" /> ملاحظة للمحضر: {{ $note }}
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 border-t border-slate-200 dark:border-slate-800 pt-3 text-[11px] leading-6 text-slate-500 dark:text-slate-400">
                    <span class="font-medium text-slate-600 dark:text-slate-400">القواعد:</span>
                    <code class="text-sky-700 dark:text-sky-400">@اسم</code> المكلف (الأول هو المسؤول) ·
                    <code class="text-amber-700 dark:text-amber-400">اليوم، بكرة، الخميس، 15/12</code> التاريخ ·
                    <code class="text-violet-700 dark:text-violet-400">#قسم</code> القسم (استخدم _ بدل المسافة) ·
                    السطر بدون @ يروح للمحضر كملاحظة.
                    <div class="mt-1">الأسماء المتاحة: {{ $this->members->map(fn ($member) => '@'.$member->mentionHandle())->implode('  ') }}</div>
                </div>
            </div>
        </div>
    @endif

    <livewire:tasks.drawer />
</div>
