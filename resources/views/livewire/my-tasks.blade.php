@php
    $user = auth()->user();
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'صباح الخير' : 'مساء الخير';
@endphp

<div class="mx-auto max-w-4xl px-6 py-7 lg:px-8">
    <h1 class="text-title font-semibold text-fg">{{ $greeting }} يا {{ \Illuminate\Support\Str::of($user->name)->explode(' ')->first() }}</h1>
    <div class="mt-1 flex flex-wrap items-center gap-3">
        <p class="text-sm text-fg-secondary">{{ now()->translatedFormat('l، j F') }}</p>
        @if ($this->activeSprint)
            <button type="button" wire:click="$toggle('currentSprintOnly')"
                @class(['chip ms-auto', 'chip-on' => $currentSprintOnly])>
                <x-icon name="flag" /> {{ $this->activeSprint->name }} فقط
            </button>
        @endif
    </div>

    <div class="mt-6 grid grid-cols-3 gap-3">
        <div class="rounded-xl border border-line bg-surface px-4 py-3.5">
            <div class="text-meta text-fg-secondary">متأخرة</div>
            <div @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-rose-600 dark:text-rose-400' => $this->groups['overdue']['tasks']->isNotEmpty(), 'text-fg' => $this->groups['overdue']['tasks']->isEmpty()])>{{ $this->groups['overdue']['tasks']->count() }}</div>
        </div>
        <div class="rounded-xl border border-line bg-surface px-4 py-3.5">
            <div class="text-meta text-fg-secondary">اليوم</div>
            <div class="mt-1 text-2xl font-semibold tabular-nums text-fg">{{ $this->groups['today']['tasks']->count() }}</div>
        </div>
        <div class="rounded-xl border border-line bg-surface px-4 py-3.5">
            <div class="text-meta text-fg-secondary">تنتظر مراجعتي</div>
            <div @class(['mt-1 text-2xl font-semibold tabular-nums', 'text-amber-600 dark:text-amber-400' => $this->awaitingReview->isNotEmpty(), 'text-fg' => $this->awaitingReview->isEmpty()])>{{ $this->awaitingReview->count() }}</div>
        </div>
    </div>

    @if ($this->awaitingReview->isNotEmpty())
        <section class="mt-6">
            <h2 class="mb-1 flex h-9 items-center gap-2 text-base font-semibold text-fg"><x-icon name="eye" class="size-[18px] text-amber-600 dark:text-amber-400" /> تنتظر مراجعتي</h2>
            @foreach ($this->awaitingReview as $task)
                @include('livewire.partials.my-task-row', ['task' => $task, 'showCheck' => false])
            @endforeach
        </section>
    @endif

    @foreach ($this->groups as $key => $group)
        <section x-data="{ collapsed: @js($group['collapsed']) }" wire:key="group-{{ $key }}" class="mt-7">
            <button type="button" @click="collapsed = ! collapsed" class="group/head mb-1 flex h-9 items-center gap-2 rounded-md text-base font-semibold text-fg">
                <x-icon name="chevron-down" class="size-4 text-fg-muted transition-transform duration-150 group-hover/head:text-fg" x-bind:class="collapsed && '-rotate-90 rtl:rotate-90'" />
                <x-icon :name="$group['icon']" class="size-[18px] {{ $group['tone'] }}" />
                {{ $group['label'] }}
                <span class="rounded-md bg-soft px-1.5 text-xs font-medium tabular-nums text-fg-secondary">{{ $group['tasks']->count() }}</span>
            </button>
            <div x-show="! collapsed">
                @forelse ($group['tasks'] as $task)
                    @include('livewire.partials.my-task-row', ['task' => $task, 'showCheck' => true])
                @empty
                    <p class="border-b border-line-soft py-2.5 ps-6 text-sm text-fg-secondary">ما فيه مهام هنا</p>
                @endforelse
            </div>
        </section>
    @endforeach

    <livewire:tasks.drawer />
</div>
