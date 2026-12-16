<div>
    @if ($this->task)
        @php
            $task = $this->task;
        @endphp
        <div class="fixed inset-0 z-40 bg-slate-900/10 dark:bg-black/40" wire:click="close"></div>

        <aside x-data="attachmentUploader(@js([
                'maxBytes' => config('attachments.max_kb') * 1024,
                'maxLabel' => \App\Models\Attachment::formatSize(config('attachments.max_kb') * 1024),
                'extensions' => config('attachments.extensions'),
                'canUpload' => $this->canUpdate,
            ]))"
            @keydown.escape.window="preview ? preview = null : $wire.close()"
            @paste="paste($event)"
            @dragenter.prevent="if (canUpload && $event.dataTransfer?.types.includes('Files')) dragging = true"
            class="fixed inset-y-0 end-0 z-50 flex w-full max-w-lg animate-sheet-in flex-col border-s border-line bg-surface pt-[env(safe-area-inset-top)] shadow-2xl shadow-slate-900/10 sm:animate-drawer-in dark:shadow-black/40">
            {{-- Drop files anywhere on the panel --}}
            <div x-cloak x-show="dragging" @dragover.prevent @dragleave.prevent="dragging = false" @drop.prevent="drop($event)"
                class="absolute inset-0 z-20 m-2 flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-accent bg-surface/95 text-selected-fg">
                <x-icon name="paperclip" class="pointer-events-none size-8" />
                <span class="pointer-events-none text-sm font-medium">أفلت الملفات هنا لإرفاقها</span>
            </div>

            {{-- Top bar --}}
            <div class="flex h-14 shrink-0 items-center gap-2 border-b border-line px-5">
                @if ($this->canUpdate)
                    <x-button size="sm" wire:click="toggleComplete" :variant="$task->isDone() ? 'secondary' : 'secondary'"
                        @class(['!border-emerald-500/40 !bg-emerald-500/10 !text-emerald-700 dark:!text-emerald-300' => $task->isDone()])>
                        <x-icon name="check" class="size-4" />
                        {{ $task->isDone() ? 'منتهية' : 'تحديد كمنتهي' }}
                    </x-button>
                @endif

                <div class="ms-auto flex items-center gap-0.5 text-fg-secondary">
                    <button type="button" x-data="{ copied: false }"
                        @click="navigator.clipboard.writeText('{{ route('projects.show', ['project' => $task->project_id, 'task' => $task->id]) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                        class="flex size-8 items-center justify-center rounded-md transition-colors hover:bg-hover hover:text-fg" title="نسخ رابط المهمة">
                        <x-icon name="link" class="size-[18px]" x-show="! copied" />
                        <x-icon name="check" class="size-[18px] text-emerald-600 dark:text-emerald-400" x-cloak x-show="copied" />
                    </button>
                    @can('deleteTasks', $task->project)
                        <button type="button" wire:click="deleteTask" wire:confirm="تحذف المهمة نهائياً؟" data-confirm-text="بتنحذف معها المهام الفرعية والتعليقات والمرفقات." data-confirm-button="حذف المهمة" class="flex size-8 items-center justify-center rounded-md transition-colors hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400" title="حذف المهمة">
                            <x-icon name="trash" class="size-[18px]" />
                        </button>
                    @endcan
                    <span class="mx-1 h-5 w-px bg-line"></span>
                    <button type="button" wire:click="close" class="flex size-8 items-center justify-center rounded-md transition-colors hover:bg-hover hover:text-fg" title="إغلاق (Esc)">
                        <x-icon name="x" class="size-[18px]" />
                    </button>
                </div>
            </div>

            <div class="flex-1 overflow-y-auto px-5 pt-5 pb-6">
                <a href="{{ route('projects.show', $task->project) }}" wire:navigate class="mb-1.5 inline-flex items-center gap-1.5 text-meta text-fg-secondary transition-colors hover:text-fg">
                    <span class="size-2 rounded-[3px] {{ $task->project->color->dotClasses() }}"></span>{{ $task->project->name }}
                </a>

                {{-- Title --}}
                @if ($this->canUpdate)
                    <textarea wire:model.blur="title" rows="1" x-data x-init="$el.style.height = $el.scrollHeight + 'px'" @input="$el.style.height = 'auto'; $el.style.height = $el.scrollHeight + 'px'"
                        @keydown.enter.prevent="$el.blur()"
                        class="-mx-1.5 w-full resize-none rounded-md px-1.5 py-0.5 text-xl leading-8 font-semibold text-fg transition-colors hover:bg-hover focus:bg-hover focus:outline-none"></textarea>
                @else
                    <h2 class="text-xl leading-8 font-semibold text-fg">{{ $task->title }}</h2>
                @endif

                {{-- Fields --}}
                <dl class="mt-4 space-y-0.5 text-sm">
                    <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-start gap-2 py-0.5">
                        <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="user" class="size-4 text-fg-muted" />المكلفين</dt>
                        <dd class="flex min-h-8 flex-wrap items-center gap-1.5">
                            @foreach ($task->assignees as $assignee)
                                <span wire:key="drawer-assignee-{{ $assignee->id }}" class="inline-flex h-7 items-center gap-1.5 rounded-full border border-line bg-surface ps-0.5 pe-2">
                                    <x-avatar :user="$assignee" size="sm" class="ring-0" />
                                    <span class="text-meta text-fg">{{ $assignee->name }}</span>
                                    @if ($assignee->pivot->is_owner)
                                        <x-icon name="star" class="size-3.5 fill-amber-400 text-amber-500" title="المسؤول الرئيسي" />
                                    @elseif ($this->canUpdate)
                                        <button type="button" wire:click="makeResponsible({{ $assignee->id }})" class="text-fg-muted hover:text-amber-500" title="اجعله المسؤول الرئيسي">
                                            <x-icon name="star" class="size-3.5" />
                                        </button>
                                    @endif
                                </span>
                            @endforeach

                            @if ($this->canUpdate)
                                <x-dropdown width="w-56">
                                    <x-slot:trigger>
                                        <button type="button" class="flex size-7 items-center justify-center rounded-full border border-dashed border-line-strong text-fg-muted hover:border-fg-muted hover:text-fg-secondary" aria-label="إضافة مكلف">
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

                    <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                        <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="calendar" class="size-4 text-fg-muted" />التاريخ</dt>
                        <dd class="flex items-center gap-2">
                            @if ($this->canUpdate)
                                <input type="date" value="{{ $task->due_date?->toDateString() }}" wire:change="setDueDate($event.target.value)"
                                    @class(['h-8 rounded-md border border-transparent bg-transparent px-1.5 text-sm transition-colors hover:border-line hover:bg-hover focus:border-accent focus:outline-none', 'text-rose-600 dark:text-rose-400' => $task->isOverdue()])>
                            @endif
                            <span @class(['text-meta', 'font-medium text-rose-600 dark:text-rose-400' => $task->isOverdue(), 'text-fg-secondary' => ! $task->isOverdue()])>
                                {{ $task->dueLabel() ?? ($this->canUpdate ? '' : 'بدون تاريخ') }}{{ $task->isOverdue() ? ' — متأخرة' : '' }}
                            </span>
                        </dd>
                    </div>

                    <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                        <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="check-circle" class="size-4 text-fg-muted" />الحالة</dt>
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

                    <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                        <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="folder" class="size-4 text-fg-muted" />القسم</dt>
                        <dd>
                            @if ($this->canUpdate)
                                <select wire:change="setSection($event.target.value)" class="h-8 rounded-md border border-transparent bg-transparent px-1.5 text-sm text-fg transition-colors hover:border-line hover:bg-hover focus:border-accent focus:outline-none">
                                    @foreach ($task->project->sections as $section)
                                        <option value="{{ $section->id }}" @selected($section->id === $task->section_id)>{{ $section->name }}</option>
                                    @endforeach
                                </select>
                            @else
                                {{ $task->section?->name }}
                            @endif
                        </dd>
                    </div>

                    <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                        <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="flag" class="size-4 text-fg-muted" />الأولوية</dt>
                        <dd>
                            @if ($this->canUpdate)
                                <x-dropdown width="w-36">
                                    <x-slot:trigger>
                                        <button type="button" class="flex h-8 items-center gap-1.5 rounded-md px-1.5 transition-colors hover:bg-hover {{ $task->priority->textClasses() }}">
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
                        <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                            <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="board" class="size-4 text-fg-muted" />الـ Sprint</dt>
                            <dd>
                                @if ($this->sprints->isNotEmpty())
                                    <select wire:change="setSprint($event.target.value)" class="h-8 max-w-full rounded-md border border-transparent bg-transparent px-1.5 text-sm text-fg transition-colors hover:border-line hover:bg-hover focus:border-accent focus:outline-none">
                                        <option value="">بدون Sprint</option>
                                        @foreach ($this->sprints as $sprintOption)
                                            <option value="{{ $sprintOption->id }}" @selected($sprintOption->id === $task->sprint_id)>{{ $sprintOption->name }} ({{ $sprintOption->rangeLabel() }})</option>
                                        @endforeach
                                        @if ($task->sprint && ! $task->sprint->isOpen())
                                            <option value="{{ $task->sprint_id }}" selected disabled>{{ $task->sprint->name }} (منتهي)</option>
                                        @endif
                                    </select>
                                @elseif ($task->sprint)
                                    <a href="{{ route('sprints.show', $task->sprint) }}" wire:navigate class="font-medium text-accent hover:underline">{{ $task->sprint->name }}</a>
                                @endif
                            </dd>
                        </div>
                    @endif

                    @if ($task->meeting)
                        <div class="grid min-h-9 grid-cols-[7.5rem_minmax(0,1fr)] items-center gap-2 py-0.5">
                            <dt class="flex h-8 items-center gap-2 text-meta text-fg-secondary"><x-icon name="users" class="size-4 text-fg-muted" />من اجتماع</dt>
                            <dd><a href="{{ route('meetings.show', $task->meeting) }}" wire:navigate class="font-medium text-accent hover:underline">{{ $task->meeting->title }}</a></dd>
                        </div>
                    @endif
                </dl>

                {{-- Description --}}
                <div class="mt-5 border-t border-line-soft pt-5">
                    <div class="mb-2 text-sm font-semibold text-fg">الوصف</div>
                    @if ($this->canUpdate)
                        <textarea wire:model.blur="description" rows="3" placeholder="تفاصيل إضافية…"
                            class="field min-h-24 py-2 leading-6"></textarea>
                    @else
                        <p class="whitespace-pre-line text-sm leading-6 text-fg">{{ $task->description ?: '—' }}</p>
                    @endif
                </div>

                {{-- Attachments --}}
                @php
                    $attachments = $task->attachments;
                @endphp
                <div class="mt-5 border-t border-line-soft pt-5">
                    <div class="mb-2 flex items-center justify-between">
                        <div class="text-sm font-semibold text-fg">
                            المرفقات
                            @if ($attachments->isNotEmpty())
                                <span class="ms-1 text-meta font-medium tabular-nums text-fg-secondary">{{ $attachments->count() }}</span>
                            @endif
                        </div>
                        @if ($this->canUpdate && $attachments->isNotEmpty())
                            <button type="button" @click="pick()" class="inline-flex h-7 items-center gap-1 rounded-md px-2 text-meta font-medium text-fg-secondary transition-colors hover:bg-hover hover:text-accent">
                                <x-icon name="paperclip" class="size-3.5" /> إرفاق ملف
                            </button>
                        @endif
                    </div>

                    @if ($this->canUpdate)
                        <input type="file" x-ref="attachmentInput" multiple class="hidden" @change="add($event.target.files)"
                            accept="{{ collect(config('attachments.extensions'))->map(fn ($extension) => '.'.$extension)->implode(',') }}">
                    @endif

                    @if ($attachments->isNotEmpty())
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($attachments as $attachment)
                                <div wire:key="attachment-{{ $attachment->id }}" class="group/att relative overflow-hidden rounded-lg border border-line">
                                    @if ($attachment->isImage())
                                        <button type="button" class="block aspect-[4/3] w-full bg-soft"
                                            @click="preview = @js(['url' => $attachment->url(), 'download' => $attachment->url(download: true), 'name' => $attachment->name])">
                                            <img src="{{ $attachment->url() }}" alt="{{ $attachment->name }}" loading="lazy" class="size-full object-cover">
                                        </button>
                                    @else
                                        <a href="{{ $attachment->url() }}" target="_blank" rel="noopener" class="flex aspect-[4/3] flex-col items-center justify-center gap-1 bg-subtle text-fg-muted hover:text-fg-secondary">
                                            <x-icon name="document" class="size-7" />
                                            <span class="rounded bg-soft px-1.5 text-[10px] font-semibold text-fg-secondary">{{ $attachment->extension() }}</span>
                                        </a>
                                    @endif
                                    <div class="px-2 py-1.5">
                                        <div class="truncate text-xs text-fg" title="{{ $attachment->name }}">{{ $attachment->name }}</div>
                                        <div class="truncate text-[11px] text-fg-secondary">{{ $attachment->sizeLabel() }} · {{ $attachment->user?->name ?? 'مستخدم محذوف' }}</div>
                                    </div>
                                    <div class="absolute top-1 end-1 flex gap-1 opacity-100 sm:opacity-0 sm:group-hover/att:opacity-100 sm:focus-within:opacity-100">
                                        <a href="{{ $attachment->url(download: true) }}" class="flex size-6 items-center justify-center rounded-md bg-surface/90 text-fg-secondary shadow-sm backdrop-blur hover:text-fg" title="تنزيل">
                                            <x-icon name="download" class="size-3.5" />
                                        </a>
                                        @if ($this->canDeleteAttachment($attachment))
                                            <button type="button" wire:click="deleteAttachment({{ $attachment->id }})" wire:confirm="تحذف المرفق؟" data-confirm-text="{{ $attachment->name }}" data-confirm-button="حذف المرفق"
                                                class="flex size-6 items-center justify-center rounded-md bg-surface/90 text-fg-secondary shadow-sm backdrop-blur hover:text-rose-600 dark:hover:text-rose-400" title="حذف المرفق">
                                                <x-icon name="trash" class="size-3.5" />
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @elseif (! $this->canUpdate)
                        <p class="text-sm text-fg-secondary">ما فيه مرفقات</p>
                    @endif

                    {{-- Upload in progress --}}
                    <div x-cloak x-show="uploading" class="mt-2 rounded-lg border border-line px-3 py-2">
                        <div class="flex items-center justify-between gap-2 text-xs text-fg-secondary">
                            <span class="truncate" x-text="uploading?.name"></span>
                            <span class="shrink-0 tabular-nums text-fg-secondary" x-text="queue.length ? `باقي ${queue.length}` : (progress < 100 ? `${progress}%` : 'يضغط…')"></span>
                        </div>
                        <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-soft">
                            <div class="h-full rounded-full bg-primary-500 transition-[width]" :style="`width: ${progress}%`"></div>
                        </div>
                    </div>

                    @if ($this->canUpdate && $attachments->isEmpty())
                        <button type="button" @click="pick()" x-show="! uploading"
                            class="flex w-full flex-col items-center gap-1 rounded-lg border border-dashed border-line-strong px-3 py-4 text-center text-fg-secondary transition-colors hover:border-accent hover:bg-selected hover:text-selected-fg">
                            <x-icon name="paperclip" class="size-5" />
                            <span class="text-sm">اسحب ملف هنا، أو الصق صورة، أو اضغط للاختيار</span>
                            <span class="text-xs text-fg-secondary">صور، PDF، Word، Excel… حتى {{ \App\Models\Attachment::formatSize(config('attachments.max_kb') * 1024) }}. الصور تنضغط تلقائياً.</span>
                        </button>
                    @endif
                </div>

                {{-- Subtasks --}}
                <div class="mt-5 border-t border-line-soft pt-5">
                    <div class="mb-2 flex items-center gap-2 text-sm font-semibold text-fg">
                        المهام الفرعية
                        @if ($task->subtasks->isNotEmpty())
                            @php
                                $doneSubtasks = $task->subtasks->where('is_done', true)->count();
                            @endphp
                            <span class="text-meta font-medium tabular-nums text-fg-secondary">{{ $doneSubtasks }}/{{ $task->subtasks->count() }}</span>
                            <span class="h-1 w-16 overflow-hidden rounded-full bg-soft"><span class="block h-full rounded-full bg-emerald-500" style="width: {{ round($doneSubtasks / $task->subtasks->count() * 100) }}%"></span></span>
                        @endif
                    </div>
                    @foreach ($task->subtasks as $subtask)
                        <div wire:key="subtask-{{ $subtask->id }}" class="group/sub -mx-1.5 flex min-h-9 items-center gap-2.5 rounded-md px-1.5 transition-colors hover:bg-hover">
                            <button type="button" @if ($this->canUpdate) wire:click="toggleSubtask({{ $subtask->id }})" @endif
                                @class(['flex size-4 shrink-0 items-center justify-center rounded border', 'border-emerald-500 bg-emerald-500 text-white' => $subtask->is_done, 'border-line-strong text-transparent' => ! $subtask->is_done])>
                                <x-icon name="check" class="size-3" />
                            </button>
                            <span @class(['flex-1 text-sm', 'text-fg-secondary line-through decoration-fg-muted' => $subtask->is_done, 'text-fg' => ! $subtask->is_done])>{{ $subtask->title }}</span>
                            @if ($this->canUpdate)
                                <button type="button" wire:click="deleteSubtask({{ $subtask->id }})" class="flex size-6 items-center justify-center rounded text-fg-muted opacity-0 transition hover:text-rose-600 group-hover/sub:opacity-100 focus:opacity-100 dark:hover:text-rose-400" aria-label="حذف">
                                    <x-icon name="x" class="size-4" />
                                </button>
                            @endif
                        </div>
                    @endforeach
                    @if ($this->canUpdate)
                        <div class="-mx-1.5 flex min-h-9 items-center gap-2.5 rounded-md px-1.5 focus-within:bg-hover">
                            <x-icon name="plus" class="size-4 text-fg-muted" />
                            <input type="text" wire:model="newSubtask" wire:keydown.enter="addSubtask" placeholder="إضافة مهمة فرعية" class="flex-1 bg-transparent text-sm text-fg placeholder:text-fg-secondary focus:outline-none">
                        </div>
                    @endif
                </div>

                {{-- Timeline: comments and activity --}}
                <div class="mt-5 border-t border-line-soft pt-5">
                    <div class="mb-3 text-sm font-semibold text-fg">التعليقات والنشاط</div>
                    <div class="space-y-4">
                        @foreach ($this->timeline as $entry)
                            @if ($entry instanceof \App\Models\Comment)
                                <div wire:key="comment-{{ $entry->id }}" class="flex gap-2.5">
                                    <x-avatar :user="$entry->user" size="sm" class="ring-0" />
                                    <div class="min-w-0 flex-1">
                                        <div class="text-meta"><span class="font-semibold text-fg">{{ $entry->user->name }}</span> <span class="ms-1 text-xs text-fg-secondary">{{ $entry->created_at->diffForHumans() }}</span></div>
                                        <p class="mt-0.5 whitespace-pre-line text-sm leading-6 text-fg">{!! preg_replace('/@([\p{L}\p{N}_.-]+)/u', '<span class="font-medium text-accent">@$1</span>', e($entry->body)) !!}</p>
                                    </div>
                                </div>
                            @else
                                <div wire:key="activity-{{ $entry->id }}" class="flex items-center gap-2 ps-1.5 text-xs text-fg-secondary">
                                    <x-icon name="history" class="size-3.5 shrink-0 text-fg-muted" />
                                    <span>{{ $entry->user?->name ?? 'النظام' }} {{ $entry->description }} · {{ $entry->created_at->diffForHumans() }}</span>
                                </div>
                            @endif
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Comment box --}}
            <form wire:submit="addComment" class="shrink-0 border-t border-line bg-surface px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))]">
                <div class="flex items-end gap-2">
                    <textarea wire:model="newComment" rows="1" placeholder="اكتب تعليق… واستخدم @ للإشارة لزميل"
                        @keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); $wire.addComment() }"
                        class="field max-h-32 min-h-9 flex-1 resize-none py-1.5"></textarea>
                    <x-button type="submit" variant="primary" size="sm" class="h-9">إرسال</x-button>
                </div>
                @if ($this->members->isNotEmpty())
                    <div class="mt-1.5 truncate text-xs text-fg-secondary">للإشارة: {{ $this->members->map(fn ($member) => '@'.$member->mentionHandle())->implode('  ') }}</div>
                @endif
            </form>

            {{-- Image preview --}}
            <template x-if="preview">
                <div class="fixed inset-0 z-[60] flex flex-col items-center justify-center gap-3 bg-black/85 p-6" @click.self="preview = null">
                    <img :src="preview.url" :alt="preview.name" class="max-h-[80vh] max-w-full rounded-lg object-contain shadow-2xl">
                    <div class="flex items-center gap-3 text-sm text-white/90">
                        <span class="max-w-[60vw] truncate" x-text="preview.name"></span>
                        <a :href="preview.download" class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">
                            <x-icon name="download" class="size-4" /> تنزيل
                        </a>
                        <button type="button" @click="preview = null" class="inline-flex items-center gap-1 rounded-md bg-white/10 px-2.5 py-1 hover:bg-white/20">
                            <x-icon name="x" class="size-4" /> إغلاق
                        </button>
                    </div>
                </div>
            </template>
        </aside>
    @endif
</div>
