<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-slate-200 dark:border-slate-800 px-6 pt-5">
        <div class="flex flex-wrap items-center gap-3">
            <span class="size-3.5 rounded-[4px] {{ $project->color->dotClasses() }}"></span>
            <h1 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $project->name }}</h1>
            @unless ($project->isPublic())
                <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-slate-800 px-2 py-0.5 text-xs text-slate-600 dark:text-slate-400">
                    <x-icon name="lock" class="size-3.5" /> خاص
                </span>
            @endunless
            @if ($project->review_required)
                <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs text-amber-700 dark:text-amber-400">
                    <x-icon name="eye" class="size-3.5" /> يحتاج مراجعة
                </span>
            @endif

            <div class="ms-auto flex items-center gap-2">
                <x-avatars :users="$this->members" :max="5" />
                @if ($this->canManage)
                    <a href="{{ route('projects.settings', $project) }}" wire:navigate class="rounded-lg p-1.5 text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-800 dark:hover:text-slate-100" title="إعدادات المشروع">
                        <x-icon name="settings" />
                    </a>
                @endif
            </div>
        </div>

        {{-- View tabs --}}
        <div class="mt-4 flex items-end gap-5 text-sm">
            <button type="button" wire:click="$set('view', 'list')"
                @class(['-mb-px flex items-center gap-1.5 border-b-2 pb-2.5', 'border-primary-600 font-medium text-slate-900 dark:border-primary-400 dark:text-slate-100' => $view === 'list', 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100' => $view !== 'list'])>
                <x-icon name="list" class="size-4" /> List
            </button>
            <button type="button" wire:click="$set('view', 'board')"
                @class(['-mb-px flex items-center gap-1.5 border-b-2 pb-2.5', 'border-primary-600 font-medium text-slate-900 dark:border-primary-400 dark:text-slate-100' => $view === 'board', 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100' => $view !== 'board'])>
                <x-icon name="board" class="size-4" /> Board
            </button>
            <button type="button" wire:click="$set('view', 'calendar')"
                @class(['-mb-px flex items-center gap-1.5 border-b-2 pb-2.5', 'border-primary-600 font-medium text-slate-900 dark:border-primary-400 dark:text-slate-100' => $view === 'calendar', 'border-transparent text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-100' => $view !== 'calendar'])>
                <x-icon name="calendar" class="size-4" /> Calendar
            </button>
        </div>
    </div>

    @if ($project->archived_at)
        <div class="mx-6 mt-3 flex items-center gap-2 rounded-lg bg-slate-100 dark:bg-slate-800 px-3 py-2 text-sm text-slate-600 dark:text-slate-400">
            <x-icon name="folder" class="size-4" />
            المشروع مؤرشف من {{ $project->archived_at->translatedFormat('j F Y') }}. ما يظهر في القوائم ولا في "مهامي".
            @if ($this->canManage)
                <a href="{{ route('projects.settings', $project) }}" wire:navigate class="ms-auto text-slate-800 dark:text-slate-200 underline">إرجاعه</a>
            @endif
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 px-6 py-3">
        <x-dropdown width="w-56">
            <x-slot:trigger>
                <button type="button" @class(['inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs', 'border-primary-200 bg-primary-50 text-primary-700 dark:border-primary-500/40 dark:bg-primary-500/15 dark:text-primary-300' => $assignee !== '', 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60' => $assignee === ''])>
                    <x-icon name="user" class="size-4" />
                    @if ($assignee === '')
                        المكلف: الكل
                    @elseif ($assignee === 'me')
                        مهامي فقط
                    @else
                        {{ $this->members->firstWhere('id', (int) $assignee)?->name ?? 'المكلف' }}
                    @endif
                    <x-icon name="chevron-down" class="size-3.5" />
                </button>
            </x-slot:trigger>
            <x-dropdown-item wire:click="$set('assignee', '')" :active="$assignee === ''">الكل</x-dropdown-item>
            <x-dropdown-item wire:click="$set('assignee', 'me')" :active="$assignee === 'me'">مهامي فقط</x-dropdown-item>
            <div class="my-1 border-t border-slate-100 dark:border-slate-800/70"></div>
            @foreach ($this->members as $member)
                <x-dropdown-item wire:click="$set('assignee', '{{ $member->id }}')" :active="$assignee === (string) $member->id" wire:key="filter-member-{{ $member->id }}">
                    <x-avatar :user="$member" size="sm" class="ring-0" /> {{ $member->name }}
                </x-dropdown-item>
            @endforeach
        </x-dropdown>

        @if ($view === 'list')
            <button type="button" wire:click="$toggle('showDone')" @class(['inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs', 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60'])>
                <x-icon name="check-circle" class="size-4" /> {{ $showDone ? 'إخفاء المنتهي' : 'إظهار المنتهي' }}
            </button>
        @else
            <select wire:model.live="sectionFilter" class="h-8 rounded-lg border border-slate-200 dark:border-slate-800 px-2 text-xs text-slate-600 dark:text-slate-400">
                <option value="">القسم: الكل</option>
                @foreach ($this->sections as $section)
                    <option value="{{ $section->id }}" wire:key="section-filter-{{ $section->id }}">{{ $section->name }}</option>
                @endforeach
            </select>
        @endif

        @if ($this->activeSprint)
            <button type="button" wire:click="$toggle('currentSprintOnly')"
                @class(['inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs', 'border-sky-600 bg-sky-600 text-white' => $currentSprintOnly, 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60' => ! $currentSprintOnly])
                title="{{ $this->activeSprint->name }} ({{ $this->activeSprint->rangeLabel() }})">
                <x-icon name="flag" class="size-4" /> Sprint الحالي
            </button>
        @endif

        @if ($this->sprintToPlan && $this->canUpdate)
            <a href="{{ route('sprints.plan', ['sprint' => $this->sprintToPlan, 'projects' => [$project->id]]) }}" wire:navigate
                class="inline-flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-xs text-slate-500 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-800 dark:hover:text-slate-100">
                <x-icon name="plus" class="size-4" /> تخطيط {{ $this->sprintToPlan->name }}
            </a>
        @endif

        <span wire:loading class="text-xs text-slate-400 dark:text-slate-500">جاري التحديث…</span>
    </div>

    <div wire:loading.class="opacity-60" wire:target="view" class="flex-1">
        @if ($view === 'board')
            @include('livewire.projects.partials.board')
        @elseif ($view === 'calendar')
            @include('livewire.projects.partials.calendar')
        @else
            @include('livewire.projects.partials.list')
        @endif
    </div>

    <livewire:tasks.drawer />
</div>
