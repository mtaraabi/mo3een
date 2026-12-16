<div class="flex min-h-full flex-col">
    {{-- Header --}}
    <div class="border-b border-line px-6 pt-5 lg:px-8">
        <a href="{{ route('projects.index') }}" wire:navigate class="inline-flex items-center gap-1 text-meta text-fg-secondary transition-colors hover:text-fg">
            المشاريع <x-icon name="chevron-left" class="size-3.5 text-fg-muted" />
        </a>
        <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
            <span class="size-3 shrink-0 rounded-[4px] {{ $project->color->dotClasses() }}"></span>
            <h1 class="text-xl font-semibold text-fg">{{ $project->name }}</h1>
            @unless ($project->isPublic())
                <span class="inline-flex h-6 items-center gap-1 rounded-md bg-soft px-2 text-xs font-medium text-fg-secondary">
                    <x-icon name="lock" class="size-3.5" /> خاص
                </span>
            @endunless
            @if ($project->review_required)
                <span class="inline-flex h-6 items-center gap-1 rounded-md bg-status-review px-2 text-xs font-medium text-status-review-fg">
                    <x-icon name="eye" class="size-3.5" /> يحتاج مراجعة
                </span>
            @endif

            <div class="ms-auto flex items-center gap-1.5">
                <x-avatars :users="$this->members" :max="5" />
                @if ($this->canManage)
                    <span class="mx-1 h-5 w-px bg-line"></span>
                    <a href="{{ route('projects.settings', $project) }}" wire:navigate class="flex size-8 items-center justify-center rounded-lg text-fg-secondary transition-colors hover:bg-hover hover:text-fg" title="إعدادات المشروع" aria-label="إعدادات المشروع">
                        <x-icon name="settings" class="size-[18px]" />
                    </a>
                @endif
            </div>
        </div>

        {{-- View tabs --}}
        <div class="mt-3 flex items-end gap-6">
            <button type="button" wire:click="$set('view', 'list')" @class(['tab', 'tab-on' => $view === 'list'])>
                <x-icon name="list" /> List
            </button>
            <button type="button" wire:click="$set('view', 'board')" @class(['tab', 'tab-on' => $view === 'board'])>
                <x-icon name="board" /> Board
            </button>
            <button type="button" wire:click="$set('view', 'calendar')" @class(['tab', 'tab-on' => $view === 'calendar'])>
                <x-icon name="calendar" /> Calendar
            </button>
        </div>
    </div>

    @if ($project->archived_at)
        <div class="mx-6 mt-3 flex items-center gap-2 rounded-lg border border-line bg-subtle px-3 py-2 text-sm text-fg-secondary lg:mx-8">
            <x-icon name="folder" class="size-4" />
            المشروع مؤرشف من {{ $project->archived_at->translatedFormat('j F Y') }}. ما يظهر في القوائم ولا في "مهامي".
            @if ($this->canManage)
                <a href="{{ route('projects.settings', $project) }}" wire:navigate class="ms-auto text-fg underline">إرجاعه</a>
            @endif
        </div>
    @endif

    {{-- Toolbar --}}
    <div class="flex flex-wrap items-center gap-2 px-6 py-3 lg:px-8">
        <x-dropdown width="w-56">
            <x-slot:trigger>
                <button type="button" @class(['chip', 'chip-on' => $assignee !== ''])>
                    <x-icon name="user" class="size-4" />
                    @if ($assignee === '')
                        المكلف: الكل
                    @elseif ($assignee === 'me')
                        مهامي فقط
                    @else
                        {{ $this->members->firstWhere('id', (int) $assignee)?->name ?? 'المكلف' }}
                    @endif
                    <x-icon name="chevron-down" class="!size-3.5 opacity-60" />
                </button>
            </x-slot:trigger>
            <x-dropdown-item wire:click="$set('assignee', '')" :active="$assignee === ''">الكل</x-dropdown-item>
            <x-dropdown-item wire:click="$set('assignee', 'me')" :active="$assignee === 'me'">مهامي فقط</x-dropdown-item>
            <div class="my-1 border-t border-line-soft"></div>
            @foreach ($this->members as $member)
                <x-dropdown-item wire:click="$set('assignee', '{{ $member->id }}')" :active="$assignee === (string) $member->id" wire:key="filter-member-{{ $member->id }}">
                    <x-avatar :user="$member" size="sm" class="ring-0" /> {{ $member->name }}
                </x-dropdown-item>
            @endforeach
        </x-dropdown>

        @if ($view === 'list')
            <button type="button" wire:click="$toggle('showDone')" @class(['chip', 'chip-on' => $showDone])>
                <x-icon name="check-circle" class="size-4" /> {{ $showDone ? 'إخفاء المنتهي' : 'إظهار المنتهي' }}
            </button>
        @else
            <select wire:model.live="sectionFilter" class="field h-8 w-auto pe-8 text-meta font-medium text-fg-secondary">
                <option value="">القسم: الكل</option>
                @foreach ($this->sections as $section)
                    <option value="{{ $section->id }}" wire:key="section-filter-{{ $section->id }}">{{ $section->name }}</option>
                @endforeach
            </select>
        @endif

        @if ($this->activeSprint)
            <button type="button" wire:click="$toggle('currentSprintOnly')"
                @class(['chip', 'chip-on' => $currentSprintOnly])
                title="{{ $this->activeSprint->name }} ({{ $this->activeSprint->rangeLabel() }})">
                <x-icon name="flag" class="size-4" /> Sprint الحالي
            </button>
        @endif

        @if ($this->sprintToPlan && $this->canUpdate)
            <a href="{{ route('sprints.plan', ['sprint' => $this->sprintToPlan, 'projects' => [$project->id]]) }}" wire:navigate
                class="chip border-transparent bg-transparent">
                <x-icon name="plus" /> تخطيط {{ $this->sprintToPlan->name }}
            </a>
        @endif

        <span wire:loading class="ms-auto text-xs text-fg-secondary">جاري التحديث…</span>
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
