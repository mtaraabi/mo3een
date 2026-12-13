@php
    $link = fn (bool $active) => $active
        ? 'flex items-center gap-2.5 rounded-lg bg-slate-200/70 dark:bg-slate-800 px-2.5 py-1.5 text-sm font-medium text-slate-900 dark:text-slate-100'
        : 'flex items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-sm text-slate-600 dark:text-slate-400 hover:bg-slate-200/50 dark:hover:bg-slate-800/70 hover:text-slate-900 dark:hover:text-slate-100';
@endphp

<aside class="flex h-full w-60 flex-col border-e border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-900/60">
    <div class="flex items-center gap-2 px-4 py-4">
        <span class="flex size-8 items-center justify-center rounded-lg bg-primary-600 text-sm font-semibold text-white">م</span>
        <div>
            <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">معين</div>
            <div class="text-[11px] text-slate-500 dark:text-slate-400">رواد الترميز</div>
        </div>
    </div>

    <nav class="flex-1 space-y-0.5 overflow-y-auto px-2.5">
        <a href="{{ route('my-tasks') }}" wire:navigate class="{{ $link(request()->routeIs('my-tasks')) }}">
            <x-icon name="check-circle" class="size-[18px]" /> مهامي
            @if ($overdueCount > 0)
                <span class="ms-auto rounded-full bg-rose-100 dark:bg-rose-500/15 px-1.5 text-[11px] font-medium text-rose-700 dark:text-rose-400">{{ $overdueCount }}</span>
            @endif
        </a>
        <a href="{{ route('projects.index') }}" wire:navigate class="{{ $link(request()->routeIs('projects.index')) }}">
            <x-icon name="folder" class="size-[18px]" /> المشاريع
        </a>
        @if ($can(\App\Enums\Module::Sprints))
            <a href="{{ $activeSprint ? route('sprints.show', $activeSprint) : route('sprints.index') }}" wire:navigate class="{{ $link(request()->routeIs('sprints.*')) }}">
                <x-icon name="flag" class="size-[18px]" />
                <span class="min-w-0 flex-1">
                    <span class="block">الـ Sprints</span>
                    @if ($activeSprint)
                        <span class="block truncate text-[11px] font-normal text-sky-700 dark:text-sky-400">{{ $activeSprint->name }} · {{ $activeSprint->done_tasks_count }}/{{ $activeSprint->tasks_count }}</span>
                    @endif
                </span>
            </a>
        @endif
        @if ($can(\App\Enums\Module::Meetings))
            <a href="{{ route('meetings.index') }}" wire:navigate class="{{ $link(request()->routeIs('meetings.*')) }}">
                <x-icon name="users" class="size-[18px]" /> الاجتماعات
            </a>
        @endif
        <a href="{{ route('notifications') }}" wire:navigate class="{{ $link(request()->routeIs('notifications')) }}">
            <x-icon name="bell" class="size-[18px]" /> الإشعارات
            @if ($unreadCount > 0)
                <span class="ms-auto rounded-full bg-sky-100 dark:bg-sky-500/15 px-1.5 text-[11px] font-medium text-sky-700 dark:text-sky-400">{{ $unreadCount }}</span>
            @endif
        </a>

        <div class="px-2.5 pt-5 pb-1 text-[11px] font-medium text-slate-400 dark:text-slate-500">المشاريع</div>
        @foreach ($projects as $project)
            <a href="{{ route('projects.show', $project) }}" wire:navigate wire:key="nav-project-{{ $project->id }}"
                class="{{ $link(request()->route('project')?->id === $project->id) }}">
                <span class="size-2.5 shrink-0 rounded-[3px] {{ $project->color->dotClasses() }}"></span>
                <span class="truncate">{{ $project->name }}</span>
                @unless ($project->isPublic())
                    <x-icon name="lock" class="ms-auto size-3.5 text-slate-400 dark:text-slate-500" />
                @endunless
            </a>
        @endforeach
        @if ($can(\App\Enums\Module::Projects, \App\Enums\PermissionAction::Create))
            <a href="{{ route('projects.index', ['create' => 1]) }}" wire:navigate class="{{ $link(false) }} text-slate-400 dark:text-slate-500">
                <x-icon name="plus" class="size-[18px]" /> مشروع جديد
            </a>
        @endif

        @if ($can(\App\Enums\Module::Users) || $can(\App\Enums\Module::Roles))
            <div class="px-2.5 pt-5 pb-1 text-[11px] font-medium text-slate-400 dark:text-slate-500">الإدارة</div>
            @if ($can(\App\Enums\Module::Users))
                <a href="{{ route('admin.users') }}" wire:navigate class="{{ $link(request()->routeIs('admin.users')) }}">
                    <x-icon name="user" class="size-[18px]" /> المستخدمين
                </a>
            @endif
            @if ($can(\App\Enums\Module::Roles))
                <a href="{{ route('admin.roles') }}" wire:navigate class="{{ $link(request()->routeIs('admin.roles')) }}">
                    <x-icon name="shield" class="size-[18px]" /> الأدوار والصلاحيات
                </a>
            @endif
        @endif
    </nav>

    <div class="flex items-center gap-2.5 border-t border-slate-200 dark:border-slate-800 px-4 py-3">
        <a href="{{ route('profile') }}" wire:navigate class="flex min-w-0 flex-1 items-center gap-2.5 rounded-lg hover:opacity-80" title="حسابي">
            <x-avatar :user="$user" />
            <div class="min-w-0 flex-1">
                <div class="truncate text-sm font-medium text-slate-800 dark:text-slate-200">{{ $user->name }}</div>
                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $user->role?->name ?? 'بدون دور' }}</div>
            </div>
        </a>
        <livewire:theme-switcher />
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="rounded p-1.5 text-slate-400 dark:text-slate-500 hover:bg-slate-200 dark:hover:bg-slate-700 hover:text-slate-700 dark:hover:text-slate-200" title="تسجيل الخروج" aria-label="تسجيل الخروج">
                <x-icon name="logout" class="size-[18px]" />
            </button>
        </form>
    </div>
</aside>
