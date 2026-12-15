@php
    // Navigation rows: 36px high, 18px icons, selected = tinted background + semibold.
    $link = fn (bool $active) => $active
        ? 'group/nav flex h-9 items-center gap-2.5 rounded-md bg-selected px-2.5 text-sm font-semibold text-selected-fg transition-colors duration-150'
        : 'group/nav flex h-9 items-center gap-2.5 rounded-md px-2.5 text-sm font-medium text-fg-secondary transition-colors duration-150 hover:bg-hover hover:text-fg';
    $icon = fn (bool $active) => $active ? 'size-[18px] text-selected-fg' : 'size-[18px] text-fg-muted group-hover/nav:text-fg-secondary';
    $heading = 'px-2.5 pb-1.5 text-xs font-medium text-fg-secondary';
@endphp

<aside class="flex h-full w-[248px] flex-col border-e border-line bg-sidebar">
    <div class="flex h-14 shrink-0 items-center gap-2.5 px-4">
        <span class="flex size-8 items-center justify-center rounded-lg bg-action text-[15px] font-semibold text-white shadow-sm shadow-primary-900/20">م</span>
        <div class="leading-tight">
            <div class="text-[15px] font-semibold text-fg">معين</div>
            <div class="text-xs text-fg-secondary">رواد الترميز</div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 pt-2 pb-4">
        <div class="space-y-0.5">
            @php $active = request()->routeIs('my-tasks'); @endphp
            <a href="{{ route('my-tasks') }}" wire:navigate class="{{ $link($active) }}">
                <x-icon name="check-circle" class="{{ $icon($active) }}" /> مهامي
                @if ($overdueCount > 0)
                    <span class="ms-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-rose-500/12 px-1.5 text-[11px] font-semibold tabular-nums text-rose-600 dark:text-rose-300" title="مهام متأخرة">{{ $overdueCount }}</span>
                @endif
            </a>
            @php $active = request()->routeIs('projects.index'); @endphp
            <a href="{{ route('projects.index') }}" wire:navigate class="{{ $link($active) }}">
                <x-icon name="folder" class="{{ $icon($active) }}" /> المشاريع
            </a>
            @if ($can(\App\Enums\Module::Sprints))
                @php $active = request()->routeIs('sprints.*'); @endphp
                <a href="{{ $activeSprint ? route('sprints.show', $activeSprint) : route('sprints.index') }}" wire:navigate class="{{ $link($active) }} {{ $activeSprint ? '!h-auto py-1.5' : '' }}">
                    <x-icon name="flag" class="{{ $icon($active) }}" />
                    <span class="min-w-0 flex-1">
                        <span class="block">الـ Sprints</span>
                        @if ($activeSprint)
                            <span class="mt-0.5 flex items-center gap-1.5 text-xs font-normal text-fg-secondary">
                                <span class="size-1.5 shrink-0 rounded-full bg-sky-500"></span>
                                <span class="truncate">{{ $activeSprint->name }}</span>
                                <span class="shrink-0 tabular-nums text-fg-muted">·</span>
                                <span class="shrink-0 tabular-nums">{{ $activeSprint->done_tasks_count }}/{{ $activeSprint->tasks_count }}</span>
                            </span>
                        @endif
                    </span>
                </a>
            @endif
            @if ($can(\App\Enums\Module::Meetings))
                @php $active = request()->routeIs('meetings.*'); @endphp
                <a href="{{ route('meetings.index') }}" wire:navigate class="{{ $link($active) }}">
                    <x-icon name="users" class="{{ $icon($active) }}" /> الاجتماعات
                </a>
            @endif
            @php $active = request()->routeIs('notifications'); @endphp
            <a href="{{ route('notifications') }}" wire:navigate class="{{ $link($active) }}">
                <x-icon name="bell" class="{{ $icon($active) }}" /> الإشعارات
                @if ($unreadCount > 0)
                    <span class="ms-auto inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-action px-1.5 text-[11px] font-semibold tabular-nums text-white" title="غير مقروءة">{{ $unreadCount }}</span>
                @endif
            </a>
        </div>

        <div class="mt-6">
            <div class="{{ $heading }}">المشاريع</div>
            <div class="space-y-0.5">
                @foreach ($projects as $project)
                    @php $active = request()->route('project')?->id === $project->id; @endphp
                    <a href="{{ route('projects.show', $project) }}" wire:navigate wire:key="nav-project-{{ $project->id }}" class="{{ $link($active) }}">
                        <span class="flex size-[18px] shrink-0 items-center justify-center">
                            <span class="size-2.5 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                        </span>
                        <span class="truncate">{{ $project->name }}</span>
                        @unless ($project->isPublic())
                            <x-icon name="lock" class="ms-auto size-3.5 text-fg-muted" title="خاص" />
                        @endunless
                    </a>
                @endforeach
                @if ($can(\App\Enums\Module::Projects, \App\Enums\PermissionAction::Create))
                    <a href="{{ route('projects.index', ['create' => 1]) }}" wire:navigate class="{{ $link(false) }} !font-normal">
                        <x-icon name="plus" class="{{ $icon(false) }}" /> مشروع جديد
                    </a>
                @endif
            </div>
        </div>

        @if ($can(\App\Enums\Module::Users) || $can(\App\Enums\Module::Roles))
            <div class="mt-6">
                <div class="{{ $heading }}">الإدارة</div>
                <div class="space-y-0.5">
                    @if ($can(\App\Enums\Module::Users))
                        @php $active = request()->routeIs('admin.users'); @endphp
                        <a href="{{ route('admin.users') }}" wire:navigate class="{{ $link($active) }}">
                            <x-icon name="user" class="{{ $icon($active) }}" /> المستخدمين
                        </a>
                    @endif
                    @if ($can(\App\Enums\Module::Roles))
                        @php $active = request()->routeIs('admin.roles'); @endphp
                        <a href="{{ route('admin.roles') }}" wire:navigate class="{{ $link($active) }}">
                            <x-icon name="shield" class="{{ $icon($active) }}" /> الأدوار والصلاحيات
                        </a>
                    @endif
                </div>
            </div>
        @endif
    </nav>

    <div class="flex shrink-0 items-center gap-1 border-t border-line p-2.5">
        <a href="{{ route('profile') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-2.5 rounded-md p-1.5 transition-colors duration-150 hover:bg-hover" title="حسابي">
            <x-avatar :user="$user" size="lg" class="!ring-0" />
            <div class="min-w-0 flex-1 leading-tight">
                <div class="truncate text-sm font-medium text-fg">{{ $user->name }}</div>
                <div class="mt-0.5 truncate text-xs text-fg-secondary">{{ $user->role?->name ?? 'بدون دور' }}</div>
            </div>
        </a>
        <livewire:theme-switcher />
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="flex size-8 items-center justify-center rounded-md text-fg-muted transition-colors duration-150 hover:bg-hover hover:text-fg" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                <x-icon name="logout" class="size-[18px]" />
            </button>
        </form>
    </div>
</aside>
