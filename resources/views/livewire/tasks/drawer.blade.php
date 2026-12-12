<div>
    @if ($this->task)
        @php
            $task = $this->task;
        @endphp
        <div class="fixed inset-0 z-40 bg-slate-900/10 dark:bg-black/40" wire:click="close"></div>

        <aside x-data @keydown.escape.window="$wire.close()"
            class="fixed inset-y-0 end-0 z-50 flex w-full max-w-lg flex-col border-s border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-2xl">
            {{-- Top bar --}}
            <div class="flex items-center gap-2 border-b border-slate-100 dark:border-slate-800/70 px-5 py-3">
                @if ($this->canUpdate)
                    <x-button size="sm" wire:click="toggleComplete" :variant="$task->isDone() ? 'secondary' : 'secondary'"
                        @class(['!border-emerald-500 !bg-emerald-50 !text-emerald-700' => $task->isDone()])>
                        <x-icon name="check" class="size-4" />
                        {{ $task->isDone() ? 'منتهية' : 'تحديد كمنتهي' }}
                    </x-button>
                @endif

                <div class="ms-auto flex items-center gap-1 text-slate-400 dark:text-slate-500">
                    <button type="button" x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ route('projects.show', ['project' => $task->project_id, 'task' => $task->id]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                        class="rounded p-1.5 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" title="نسخ رابط المهمة">
                        <x-icon name="link" class="size-[18px]" x-show="! copied" />
                        <x-icon name="check" class="size-[18px] text-emerald-600 dark:text-emerald-400" x-cloak x-show="copied" />
                    </button>
                    @can('deleteTasks', $task->project)
                        <button type="button" wire:click="deleteTask" wire:confirm="تحذف المهمة نهائياً؟" class="rounded p-1.5 hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400" title="حذف المهمة">
                            <x-icon name="trash" class="size-[18px]" />
                        </button>
                    @endcan
                    <button type="button" wire:click="close" class="rounded p-1.5 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" title="إغلاق (Esc)">
                        <x-icon name="x" class="size-[18px]" />
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto px-5 py-4">
                <a href="{{ route('projects.show', $task->project) }}" wire:navigate class="mb-1 inline-flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100">
                    <span class="size-2 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>{{ $task->project->name }}
                </a>

                {{-- Title --}}
                @if ($this->canUpdate)
                    <textarea wire:model.blur="title" rows="1" x-data x-init="$el.style.height = $el.scrollHeight + 'px'" @input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'"
                        @keydown.enter.prevent="$el.blur()"
                        class="-mx-1 w-full resize-none rounded px-1 text-lg font-semibold text-slate-900 dark:text-slate-100 hover:bg-slate-50 dark:hover:bg-slate-800/60 focus:bg-slate-50 dark:focus:bg-slate-800/60 focus:outline-none"></textarea>
                @else
                    <h2 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $task->title }}</h2>
                @endif

                {{-- Fields --}}
                <dl class="mt-3 space-y-1 text-sm">
                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-start gap-2 py-1">
                        <dt class="pt-1 text-slate-500 dark:text-slate-400">المكلفين</dt>
                        <dd class="flex flex-wrap items-center gap-1.5">
                            @foreach ($task->assignees as $assignee)
                                <span wire:key="drawer-assignee-{{ $assignee->id }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 dark:border-slate-800 py-0.5 ps-0.5 pe-2">
                                    <x-avatar :user="$assignee" size="sm" class="ring-0" />
                                    <span class="text-xs">{{ $assignee->name }}</span>
                                    @if ($assignee->pivot->is_owner)
                                        <x-icon name="star" class="size-3.5 fill-amber-400 text-amber-500" title="المسؤول الرئيسي" />
                                    @elseif ($this->canUpdate)
                                        <button type="button" wire:click="makeResponsible({{ $assignee->id }})" class="text-slate-300 dark:text-slate-600 hover:text-amber-500" title="اجعله المسؤول الرئيسي">
                                            <x-icon name="star" class="size-3.5" />
                                        </button>
                                    @endif
                                </span>
                            @endforeach

                            @if ($this->canUpdate)
                                <x-dropdown width="w-56">
                                    <x-slot:trigger>
                                        <button type="button" class="flex size-7 items-center justify-center rounded-full border border-dashed border-slate-300 dark:border-slate-700 text-slate-400 dark:text-slate-500 hover:border-slate-500 dark:hover:border-slate-500 hover:text-slate-600 dark:hover:text-slate-300" aria-label="إضافة مكلف">
                                            <x-icon name="plus" class="size-4" />
                                        </button>
                                    </x-slot:trigger>
                                    @foreach ($this->members as $member)
                                        <x-dropdown-item x-on:click.stop="void 0" wire:click="toggleAssignee({{ $member->id }})" wire:key="drawer-member-{{ $member->id }}">
                                            <x-avatar :user="$member" size="sm" class="ring-0" />
                                            <span class="flex-1">{{ $member->name }}</span>
                                            @if ($task->assignees->contains('id', $member->id))
                                                <x-icon name="check" class="size-4 text-emerald-600 dark:text-emerald-400" />
                                            @endif
                                        </x-dropdown-item>
                                    @endforeach
                                </x-dropdown>
                            @endif
                        </dd>
                    </div>

                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                        <dt class="text-slate-500 dark:text-slate-400">التاريخ</dt>
                        <dd class="flex items-center gap-2">
                            @if ($this->canUpdate)
                                <input type="date" value="{{ $task->due_date?->toDateString() }}" wire:change="setDueDate($event.target.value)"
                                    @class(['rounded border border-transparent px-1.5 py-0.5 text-sm hover:border-slate-200 dark:hover:border-slate-700', 'text-rose-600 dark:text-rose-400' => $task->isOverdue()])>
                            @endif
                            <span @class(['text-xs', 'text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-slate-500 dark:text-slate-400' => ! $task->isOverdue()])>
                                {{ $task->dueLabel() ?? ($this->canUpdate ? '' : 'بدون تاريخ') }}{{ $task->isOverdue() ? ' — متأخرة' : '' }}
                            </span>
                        </dd>
                    </div>

                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                        <dt class="text-slate-500 dark:text-slate-400">الحالة</dt>
                        <dd>
                            @if ($this->canUpdate)
                                <x-dropdown width="w-40">
                                    <x-slot:trigger>
                                        <button type="button"><x-status-badge :status="$task->status"><x-icon name="chevron-down" class="size-3" /></x-status-badge></button>
                                    </x-slot:trigger>
                                    @foreach (\App\Enums\TaskStatus::cases() as $status)
                                        <x-dropdown-item wire:click="setStatus('{{ $status->value }}')" :active="$task->status === $status">
                                            <span class="size-2 rounded-full {{ $status->dotClasses() }}"></span> {{ $status->label() }}
                                        </x-dropdown-item>
                                    @endforeach
                                </x-dropdown>
                            @else
                                <x-status-badge :status="$task->status" />
                            @endif
                        </dd>
                    </div>

                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                        <dt class="text-slate-500 dark:text-slate-400">القسم</dt>
                        <dd>
                            @if ($this->canUpdate)
                                <select wire:change="setSection($event.target.value)" class="rounded border border-transparent px-1 py-0.5 text-sm hover:border-slate-200 dark:hover:border-slate-700">
                                    @foreach ($task->project->sections as $section)
                                        <option value="{{ $section->id }}" @selected($section->id === $task->section_id)>{{ $section->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                {{ $task->section?->name }}
                            @endif
                        </dd>
                    </div>

                    <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                        <dt class="text-slate-500 dark:text-slate-400">الأولوية</dt>
                        <dd>
                            @if ($this->canUpdate)
                                <x-dropdown width="w-36">
                                    <x-slot:trigger>
                                        <button type="button" class="flex items-center gap-1 rounded px-1 py-0.5 hover:bg-slate-100 dark:hover:bg-slate-800 {{ $task->priority->textClasses() }}">
                                            <x-icon name="flag" class="size-4" /> {{ $task->priority->label() }}
                                        </button>
                                    </x-slot:trigger>
                                    @foreach (\App\Enums\TaskPriority::cases() as $priority)
                                        <x-dropdown-item wire:click="setPriority('{{ $priority->value }}')" :active="$task->priority === $priority">
                                            <x-icon name="flag" class="size-3.5 {{ $priority->textClasses() }}" /> {{ $priority->label() }}
                                        </x-dropdown-item>
                                    @endforeach
                                </x-dropdown>
                            @else
                                <span class="{{ $task->priority->textClasses() }}">{{ $task->priority->label() }}</span>
                            @endif
                        </dd>
                    </div>

                    @if ($this->sprints->isNotEmpty() || $task->sprint)
                        <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                            <dt class="text-slate-500 dark:text-slate-400">الـ Sprint</dt>
                            <dd>
                                @if ($this->sprints->isNotEmpty())
                                    <select wire:change="setSprint($event.target.value)" class="rounded border border-transparent px-1 py-0.5 text-sm hover:border-slate-200 dark:hover:border-slate-700">
                                        <option value="">بدون Sprint</option>
                                        @foreach ($this->sprints as $sprintOption)
                                            <option value="{{ $sprintOption->id }}" @selected($sprintOption->id === $task->sprint_id)>{{ $sprintOption->name }} ({{ $sprintOption->rangeLabel() }})</option>
                                        @endforeach
                                        @if ($task->sprint && ! $task->sprint->isOpen())
                                            <option value="{{ $task->sprint_id }}" selected disabled>{{ $task->sprint->name }} (منتهي)</option>
                                        @endif
                                    </select>
                                @elseif ($task->sprint)
                                    <a href="{{ route('sprints.show', $task->sprint) }}" wire:navigate class="text-sky-700 dark:text-sky-400 hover:underline">{{ $task->sprint->name }}</a>
                                @endif
                            </dd>
                        </div>
                    @endif

                    @if ($task->meeting)
                        <div class="grid grid-cols-[6rem_minmax(0,1fr)] items-center gap-2 py-1">
                            <dt class="text-slate-500 dark:text-slate-400">من اجتماع</dt>
                            <dd><a href="{{ route('meetings.show', $task->meeting) }}" wire:navigate class="text-sky-700 dark:text-sky-400 hover:underline">{{ $task->meeting->title }}</a></dd>
                        </div>
                    @endif
                </dl>

                {{-- Description --}}
                <div class="mt-4">
                    <div class="mb-1 text-xs font-medium text-slate-500 dark:text-slate-400">الوصف</div>
                    @if ($this->canUpdate)
                        <textarea wire:model.blur="description" rows="3" placeholder="تفاصيل إضافية…"
                            class="w-full rounded-lg border border-slate-200 dark:border-slate-800 px-3 py-2 text-sm leading-6 focus:border-slate-400 dark:focus:border-slate-500 focus:outline-none"></textarea>
                    @else
                        <p class="whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-300">{{ $task->description ?: '—' }}</p>
                    @endif
                </div>

                {{-- Subtasks --}}
                <div class="mt-5">
                    <div class="mb-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        المهام الفرعية
                        @if ($task->subtasks->isNotEmpty())
                            {{ $task->subtasks->where('is_done', true)->count() }}/{{ $task->subtasks->count() }}
                        @endif
                    </div>
                    @foreach ($task->subtasks as $subtask)
                        <div wire:key="subtask-{{ $subtask->id }}" class="group/sub flex items-center gap-2 py-1">
                            <button type="button" @if ($this->canUpdate) wire:click="toggleSubtask({{ $subtask->id }})" @endif
                                @class(['flex size-4 shrink-0 items-center justify-center rounded border', 'border-emerald-500 bg-emerald-500 text-white' => $subtask->is_done, 'border-slate-300 dark:border-slate-700 text-transparent' => ! $subtask->is_done])>
                                <x-icon name="check" class="size-3" />
                            </button>
                            <span @class(['flex-1 text-sm', 'text-slate-400 dark:text-slate-500 line-through' => $subtask->is_done])>{{ $subtask->title }}</span>
                            @if ($this->canUpdate)
                                <button type="button" wire:click="deleteSubtask({{ $subtask->id }})" class="text-slate-300 dark:text-slate-600 opacity-0 group-hover/sub:opacity-100 hover:text-rose-600 dark:hover:text-rose-400" aria-label="حذف">
                                    <x-icon name="x" class="size-4" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                    @if ($this->canUpdate)
                        <div class="flex items-center gap-2 py-1">
                            <x-icon name="plus" class="size-4 text-slate-400 dark:text-slate-500" />
                            <input type="text" wire:model="newSubtask" wire:keydown.enter="addSubtask" placeholder="إضافة مهمة فرعية" class="flex-1 bg-transparent text-sm placeholder:text-slate-400 dark:placeholder:text-slate-500 focus:outline-none">
                        </div>
                    @endif
                </div>

                {{-- Timeline: comments and activity --}}
                <div class="mt-6 border-t border-slate-100 dark:border-slate-800/70 pt-4">
                    <div class="mb-3 text-xs font-medium text-slate-500 dark:text-slate-400">التعليقات والنشاط</div>
                    <div class="space-y-3">
                        @foreach ($this->timeline as $entry)
                            @if ($entry instanceof \App\Models\Comment)
                                <div wire:key="comment-{{ $entry->id }}" class="flex gap-2.5">
                                    <x-avatar :user="$entry->user" size="sm" class="ring-0" />
                                    <div class="min-w-0 flex-1">
                                        <div class="text-xs"><span class="font-medium text-slate-800 dark:text-slate-200">{{ $entry->user->name }}</span> <span class="text-slate-400 dark:text-slate-500">{{ $entry->created_at->diffForHumans() }}</span></div>
                                        <p class="mt-0.5 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-300">{!! preg_replace('/@([\p{L}\p{N}_.-]+)/u', '<span class="text-sky-700">@$1</span>', e($entry->body)) !!}</p>
                                    </div>
                                </div>
                            @else
                                <div wire:key="activity-{{ $entry->id }}" class="flex items-center gap-2 ps-1 text-xs text-slate-400 dark:text-slate-500">
                                    <x-icon name="history" class="size-3.5" />
                                    <span>{{ $entry->user?->name ?? 'النظام' }} {{ $entry->description }} · {{ $entry->created_at->diffForHumans() }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Comment box --}}
            <form wire:submit="addComment" class="border-t border-slate-100 dark:border-slate-800/70 p-3">
                <div class="flex items-end gap-2">
                    <textarea wire:model="newComment" rows="1" placeholder="اكتب تعليق… واستخدم @ للإشارة لزميل"
                        @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.addComment() }"
                        class="max-h-32 flex-1 resize-none rounded-lg border border-slate-200 dark:border-slate-800 px-3 py-2 text-sm focus:border-slate-400 dark:focus:border-slate-500 focus:outline-none"></textarea>
                    <x-button type="submit" variant="primary" size="sm" class="h-9">إرسال</x-button>
                </div>
                @if ($this->members->isNotEmpty())
                    <div class="mt-1.5 text-[11px] text-slate-400 dark:text-slate-500">للإشارة: {{ $this->members->map(fn ($member) => '@'.$member->mentionHandle())->implode('  ') }}</div>
                @endif
            </form>
        </aside>
    @endif
</div>
