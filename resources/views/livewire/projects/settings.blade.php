<div class="mx-auto max-w-3xl px-6 py-7 lg:px-8">
    <a href="{{ route('projects.show', $project) }}" wire:navigate class="mb-2 inline-flex items-center gap-1 text-meta text-fg-secondary transition-colors hover:text-fg">
        <x-icon name="chevron-right" class="size-4" /> رجوع للمشروع
    </a>
    <h1 class="text-title font-semibold text-fg">إعدادات المشروع</h1>

    {{-- Details --}}
    <form wire:submit="save" class="mt-6 space-y-4 rounded-xl border border-line p-5 bg-surface">
        <div>
            <x-input-label for="name">اسم المشروع</x-input-label>
            <input wire:model="name" id="name" type="text" class="field h-9">
            <x-input-error for="name" />
        </div>
        <div>
            <x-input-label for="description">الوصف</x-input-label>
            <textarea wire:model="description" id="description" rows="2" class="field py-2 leading-6"></textarea>
        </div>
        <div>
            <x-input-label>اللون</x-input-label>
            <div class="flex flex-wrap gap-2">
                @foreach (\App\Enums\Color::cases() as $option)
                    <button type="button" wire:click="$set('color', '{{ $option->value }}')" wire:key="color-{{ $option->value }}"
                        @class(['size-7 rounded-full ring-offset-2', $option->dotClasses(), 'ring-2 ring-accent dark:ring-offset-slate-900' => $color === $option->value])
                        aria-label="{{ $option->value }}"></button>
                @endforeach
            </div>
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="visibility">الظهور</x-input-label>
                <select wire:model="visibility" id="visibility" class="field h-9">
                    @foreach (\App\Enums\ProjectVisibility::cases() as $option)
                        <option value="{{ $option->value }}">{{ $option->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <x-input-label for="defaultView">العرض الافتراضي للأعضاء الجدد</x-input-label>
                <select wire:model="defaultView" id="defaultView" class="field h-9">
                    <option value="list">List</option>
                    <option value="board">Board</option>
                    <option value="calendar">Calendar</option>
                </select>
            </div>
        </div>
        <label class="flex items-start gap-2 text-sm">
            <input type="checkbox" wire:model="reviewRequired" class="mt-0.5 rounded border-line-strong">
            <span>
                <span class="font-medium">المهام تحتاج مراجعة قبل الإنهاء</span>
                <span class="block text-xs text-fg-secondary">لما يضغط الموظف "منتهي" تنتقل المهمة لـ"مراجعة" ويوصل إشعار للمالك</span>
            </span>
        </label>
        <div class="flex justify-end">
            <x-button type="submit" variant="primary">حفظ</x-button>
        </div>
    </form>

    {{-- Members --}}
    <div class="mt-6 rounded-xl border border-line p-5 bg-surface">
        <h2 class="font-semibold text-fg">الأعضاء</h2>
        <p class="mt-0.5 text-xs text-fg-secondary">المالك يدير الإعدادات، العضو يضيف ويعدل المهام، والمشاهد يشوف بس.</p>

        <div class="mt-4 divide-y divide-line-soft">
            @foreach ($this->members as $member)
                <div wire:key="member-{{ $member->id }}" class="flex items-center gap-3 py-2">
                    <x-avatar :user="$member" />
                    <div class="min-w-0 flex-1">
                        <div class="text-sm font-medium text-fg">{{ $member->name }}</div>
                        <div class="text-xs text-fg-secondary">{{ $member->role?->name }}</div>
                    </div>
                    <select wire:change="changeRole({{ $member->id }}, $event.target.value)" class="rounded-lg border border-line px-2 py-1 text-sm">
                        @foreach (\App\Enums\ProjectRole::cases() as $role)
                            <option value="{{ $role->value }}" @selected($member->pivot->role === $role->value)>{{ $role->label() }}</option>
                        @endforeach
                    </select>
                    <button type="button" wire:click="removeMember({{ $member->id }})" wire:confirm="تشيل {{ $member->name }} من المشروع؟" data-confirm-button="شيله من المشروع" class="rounded p-1.5 text-fg-muted hover:bg-rose-50 dark:hover:bg-rose-500/10 hover:text-rose-600 dark:hover:text-rose-400" aria-label="إزالة">
                        <x-icon name="x" class="size-4" />
                    </button>
                </div>
            @endforeach
        </div>

        @if ($this->availableUsers->isNotEmpty())
            <form wire:submit="addMember" class="mt-4 flex flex-wrap items-start gap-2 border-t border-line-soft pt-4">
                <div class="flex-1">
                    <select wire:model="newMemberId" class="field h-9">
                        <option value="">اختر موظف…</option>
                        @foreach ($this->availableUsers as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="newMemberId" />
                </div>
                <select wire:model="newMemberRole" class="field h-9">
                    @foreach (\App\Enums\ProjectRole::cases() as $role)
                        <option value="{{ $role->value }}">{{ $role->label() }}</option>
                    @endforeach
                </select>
                <x-button type="submit" variant="primary"><x-icon name="plus" class="size-4" /> إضافة</x-button>
            </form>
        @endif
    </div>

    {{-- Danger zone --}}
    <div class="mt-6 flex flex-wrap items-center gap-3 rounded-xl border border-line p-5 bg-surface">
        <div class="flex-1">
            <div class="font-semibold text-fg">الأرشفة والحذف</div>
            <div class="text-xs text-fg-secondary">المشروع المؤرشف يختفي من القوائم ومن "مهامي" وتقدر ترجعه.</div>
        </div>
        <x-button wire:click="archive">{{ $project->archived_at ? 'إرجاع من الأرشيف' : 'أرشفة' }}</x-button>
        @can('delete', $project)
            <x-button variant="danger" wire:click="delete" wire:confirm="تحذف المشروع نهائياً؟" data-confirm-text="بتنحذف كل مهامه ومرفقاته، وما تقدر ترجعها." data-confirm-button="حذف المشروع">حذف المشروع</x-button>
        @endcan
    </div>
</div>
