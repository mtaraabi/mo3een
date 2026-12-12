@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
@endphp

<div class="mx-auto max-w-4xl px-6 py-6">
    <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">{{ $greeting }} يا {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}</h1>
    <div class="mt-0.5 flex flex-wrap items-center gap-3">
        <p class="text-sm text-slate-500 dark:text-slate-400">{{ now()->translatedFormat('l، j F') }}</p>
        @if ($this->activeSprint)
            <button type="button" wire:click="$toggle('currentSprintOnly')"
                @class(['ms-auto inline-flex h-8 items-center gap-1.5 rounded-lg border px-2.5 text-xs', 'border-sky-600 bg-sky-600 text-white' => $currentSprintOnly, 'border-slate-200 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-800/60' => ! $currentSprintOnly])>
                <x-icon name="flag" class="size-4" /> {{ $this->activeSprint->name }} فقط
            </button>
        @endif
    </div>

    <div class="mt-5 grid grid-cols-3 gap-3">
        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 p-4">
            <div class="text-xs text-slate-500 dark:text-slate-400">متأخرة</div>
            <div @class(['mt-1 text-2xl font-semibold', 'text-rose-600 dark:text-rose-400' => $this->groups['overdue']['tasks']->isNotEmpty(), 'text-slate-900 dark:text-slate-100' => $this->groups['overdue']['tasks']->isEmpty()])>{{ $this->groups['overdue']['tasks']->count() }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 p-4">
            <div class="text-xs text-slate-500 dark:text-slate-400">اليوم</div>
            <div class="mt-1 text-2xl font-semibold text-slate-900 dark:text-slate-100">{{ $this->groups['today']['tasks']->count() }}</div>
        </div>
        <div class="rounded-xl bg-slate-50 dark:bg-slate-900/60 p-4">
            <div class="text-xs text-slate-500 dark:text-slate-400">تنتظر مراجعتي</div>
            <div @class(['mt-1 text-2xl font-semibold', 'text-amber-600 dark:text-amber-400' => $this->awaitingReview->isNotEmpty(), 'text-slate-900 dark:text-slate-100' => $this->awaitingReview->isEmpty()])>{{ $this->awaitingReview->count() }}</div>
        </div>
    </div>

    @if ($this->awaitingReview->isNotEmpty())
        <section class="mt-6">
            <h2 class="mb-1 flex items-center gap-1.5 text-sm font-semibold text-amber-700 dark:text-amber-400"><x-icon name="eye" class="size-4" /> تنتظر مراجعتي</h2>
            @foreach ($this->awaitingReview as $task)
                @include('livewire.partials.my-task-row', ['task' => $task, 'showCheck' => false])
            @endforeach
        </section>
    @endif

    @foreach ($this->groups as $key => $group)
        <section x-data="{ collapsed: @js($group['collapsed']) }" wire:key="group-{{ $key }}" class="mt-6">
            <button type="button" @click="collapsed = ! collapsed" class="mb-1 flex items-center gap-1.5 text-sm font-semibold {{ $group['tone'] }}">
                <x-icon name="chevron-down" class="size-4 transition" x-bind:class="collapsed && '-rotate-90 rtl:rotate-90'" />
                <x-icon :name="$group['icon']" class="size-4" />
                {{ $group['label'] }}
                <span class="font-normal text-slate-400 dark:text-slate-500">{{ $group['tasks']->count() }}</span>
            </button>
            <div x-show="! collapsed">
                @forelse ($group['tasks'] as $task)
                    @include('livewire.partials.my-task-row', ['task' => $task, 'showCheck' => true])
                @empty
                    <p class="border-b border-slate-100 dark:border-slate-800/70 py-2 ps-6 text-sm text-slate-400 dark:text-slate-500">ما فيه مهام هنا</p>
                @endforelse
            </div>
        </section>
    @endforeach

    <livewire:tasks.drawer />
</div>
