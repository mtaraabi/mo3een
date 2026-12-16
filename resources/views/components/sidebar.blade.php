@php
    // Navigation rows: 36px high with 18px icons on computers; 44px with 22px icons on phones (finger size).
    $link = fn (bool $active) => $active
        ? 'group/nav flex h-11 items-center gap-3 rounded-lg bg-selected px-3 text-[15px] font-semibold text-selected-fg transition-colors duration-150 lg:h-9 lg:gap-2.5 lg:rounded-md lg:px-2.5 lg:text-sm'
        : 'group/nav flex h-11 items-center gap-3 rounded-lg px-3 text-[15px] font-medium text-fg-secondary transition-colors duration-150 hover:bg-hover hover:text-fg active:bg-hover-strong lg:h-9 lg:gap-2.5 lg:rounded-md lg:px-2.5 lg:text-sm';
    $icon = fn (bool $active) => $active ? 'size-[22px] text-selected-fg lg:size-[18px]' : 'size-[22px] text-fg-muted group-hover/nav:text-fg-secondary lg:size-[18px]';
    $heading = 'px-3 pb-1.5 text-xs font-medium text-fg-secondary lg:px-2.5';
@endphp

<aside class="flex h-full w-[min(86vw,22rem)] flex-col border-e border-line bg-sidebar pt-[env(safe-area-inset-top)] lg:w-[248px] lg:pt-0">
    <div class="flex h-16 shrink-0 items-center px-4 lg:h-14">
        <a href="{{ route('my-tasks') }}" wire:navigate class="rounded-md" aria-label="الرئيسية">
            <x-logo class="h-8" />
        </a>
        <button type="button" @click="sidebarOpen = false" class="ms-auto flex size-10 items-center justify-center rounded-xl text-fg-secondary active:bg-hover lg:hidden" aria-label="إغلاق القائمة">
            <x-icon name="x" class="size-6" />
        </button>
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
                        <span class="flex size-[22px] shrink-0 items-center justify-center lg:size-[18px]">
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

    <div class="flex shrink-0 items-center gap-1 border-t border-line p-2.5 pb-[max(0.625rem,env(safe-area-inset-bottom))]">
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
