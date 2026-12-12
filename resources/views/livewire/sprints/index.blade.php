<div class="mx-auto max-w-4xl px-6 py-6">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900">الـ Sprints</h1>
            <p class="mt-0.5 text-sm text-slate-500">فترة عمل محددة تجمع مهام من كل المشاريع، وتعرف في آخرها كم خلص فعلاً.</p>
        </div>
        @if ($this->canCreate)
            <x-button variant="primary" wire:click="openCreate"><x-icon name="plus" class="size-4" /> Sprint جديد</x-button>
        @endif
    </div>

    <div class="space-y-3">
        @forelse ($this->sprints as $sprint)
            @php
                $progress = $sprint->progress();
                $percent = $progress['total'] > 0 ? round($progress['done'] / $progress['total'] * 100) : 0;
            @endphp
            <a href="{{ route('sprints.show', $sprint) }}" wire:navigate wire:key="sprint-{{ $sprint->id }}"
                @class(['block rounded-xl border p-4 transition hover:shadow-sm', 'border-sky-300 bg-sky-50/40' => $sprint->isActive(), 'border-slate-200 hover:border-slate-300' => ! $sprint->isActive()])>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-medium text-slate-900">{{ $sprint->name }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs {{ $sprint->status->badgeClasses() }}">{{ $sprint->status->label() }}</span>
                    <span class="text-xs text-slate-500">{{ $sprint->rangeLabel() }}</span>
                    @if ($sprint->isActive())
                        <span @class(['ms-auto text-xs', 'text-rose-600' => $sprint->ends_on->isBefore(today()), 'text-sky-700' => ! $sprint->ends_on->isBefore(today())])>{{ $sprint->timeLeftLabel() }}</span>
                    @endif
                </div>

                @if ($sprint->goal)
                    <p class="mt-1 line-clamp-1 text-sm text-slate-500">{{ $sprint->goal }}</p>
                @endif

                <div class="mt-3 flex items-center gap-3">
                    <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $percent }}%"></div>
                    </div>
                    <span class="text-xs text-slate-600">{{ $progress['done'] }} من {{ $progress['total'] }} منتهية</span>
                </div>

                @if ($sprint->status === \App\Enums\SprintStatus::Closed && $sprint->summary)
                    <p class="mt-2 text-xs text-slate-500">
                        انخطط {{ $sprint->summary['total'] }} · خلص {{ $sprint->summary['done'] }}
                        @if ($sprint->summary['carried'] > 0)
                            · انتقل {{ $sprint->summary['carried'] }} إلى {{ $sprint->summary['next_sprint'] }}
                        @endif
                        @if ($sprint->summary['removed'] > 0)
                            · طلع {{ $sprint->summary['removed'] }} بدون Sprint
                        @endif
                    </p>
                @endif
            </a>
        @empty
            <div class="rounded-xl border border-dashed border-slate-300 p-10 text-center">
                <p class="font-medium text-slate-800">ابدأ أول Sprint</p>
                <p class="mt-1 text-sm text-slate-500">حدد البداية والنهاية، وبعدها تختار المهام من كل المشاريع.</p>
            </div>
        @endforelse
    </div>

    <x-modal name="showCreate" title="Sprint جديد">
        <form wire:submit="create" class="space-y-4">
            <div>
                <x-input-label for="name">الاسم</x-input-label>
                <input wire:model="name" id="name" type="text" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none">
                <x-input-error for="name" />
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <x-input-label for="startsOn">البداية</x-input-label>
                    <input wire:model="startsOn" id="startsOn" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <x-input-error for="startsOn" />
                </div>
                <div>
                    <x-input-label for="endsOn">النهاية</x-input-label>
                    <input wire:model="endsOn" id="endsOn" type="date" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <x-input-error for="endsOn" />
                </div>
            </div>
            <div>
                <x-input-label for="goal">الهدف (اختياري)</x-input-label>
                <textarea wire:model="goal" id="goal" rows="2" placeholder="إطلاق نسخة RMS 4.1 للعملاء" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:border-slate-500 focus:outline-none"></textarea>
            </div>
            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showCreate', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">إنشاء واختيار المهام</x-button>
            </div>
        </form>
    </x-modal>
</div>
