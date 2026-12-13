<div class="mx-auto max-w-4xl px-6 py-6">
    <div class="mb-6 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">الاجتماعات</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">اكتب البنود أثناء الاجتماع وكل بند يصير مهمة لها صاحب وتاريخ.</p>
        </div>
        @if ($this->canCreate)
            <x-button variant="primary" wire:click="$set('showCreate', true)"><x-icon name="plus" class="size-4" /> اجتماع جديد</x-button>
        @endif
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-800">
        @forelse ($this->meetings as $meeting)
            <a href="{{ route('meetings.show', $meeting) }}" wire:navigate wire:key="meeting-{{ $meeting->id }}" class="flex items-center gap-3 px-4 py-3 hover:bg-slate-50 dark:hover:bg-slate-800/60">
                <x-icon name="users" class="size-5 text-slate-400 dark:text-slate-500" />
                <div class="min-w-0 flex-1">
                    <div class="text-sm font-medium text-slate-800 dark:text-slate-200">{{ $meeting->title }}</div>
                    <div class="mt-0.5 flex items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400">
                        <span class="size-2 rounded-[3px] {{ $meeting->project->color->dotClasses() }}"></span>
                        {{ $meeting->project->name }} · {{ $meeting->held_on->translatedFormat('l j F') }} · {{ $meeting->tasks_count }} مهمة
                    </div>
                </div>
                <x-avatars :users="$meeting->attendees" />
                @if ($meeting->isFinished())
                    <span class="rounded-full bg-emerald-50 dark:bg-emerald-500/10 px-2 py-0.5 text-xs text-emerald-700 dark:text-emerald-400">منتهي</span>
                @else
                    <span class="rounded-full bg-amber-50 dark:bg-amber-500/10 px-2 py-0.5 text-xs text-amber-700 dark:text-amber-400">مسودة</span>
                @endif
            </a>
        @empty
            <div class="p-10 text-center">
                <p class="font-medium text-slate-800 dark:text-slate-200">ابدأ أول اجتماع</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">كل سطر فيه @اسم يتحول لمهمة مسندة لما تنهي الاجتماع.</p>
            </div>
        @endforelse
    </div>

    <x-modal name="showCreate" title="اجتماع جديد">
        <form wire:submit="create" class="space-y-4">
            <div>
                <x-input-label for="projectId">المشروع</x-input-label>
                <select wire:model="projectId" id="projectId" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                    <option value="">اختر المشروع…</option>
                    @foreach ($this->projects as $project)
                        <option value="{{ $project->id }}">{{ $project->name }}</option>
                    @endforeach
                </select>
                <x-input-error for="projectId" />
            </div>
            <div>
                <x-input-label for="title">العنوان</x-input-label>
                <input wire:model="title" id="title" type="text" placeholder="اجتماع RMS الأسبوعي" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="title" />
            </div>
            <div>
                <x-input-label for="heldOn">التاريخ</x-input-label>
                <input wire:model="heldOn" id="heldOn" type="date" class="rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
            </div>
            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showCreate', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">ابدأ الاجتماع</x-button>
            </div>
        </form>
    </x-modal>
</div>
