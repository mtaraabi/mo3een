@php
    $editable = $isNew ? $this->can(\App\Enums\PermissionAction::Create) : $this->can(\App\Enums\PermissionAction::Update);
@endphp

<div class="mx-auto max-w-5xl px-6 py-7 lg:px-8">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-title font-semibold text-fg">الأدوار والصلاحيات</h1>
            <p class="mt-0.5 text-sm text-fg-secondary">كل دور له جدول: وش يقدر يعرض ويضيف ويعدل ويحذف في كل قسم من النظام.</p>
        </div>
        @if ($this->can(\App\Enums\PermissionAction::Create))
            <x-button variant="primary" size="sm" wire:click="newRole"><x-icon name="plus" class="size-4" /> دور جديد</x-button>
        @endif
    </div>

    <div class="grid gap-5 md:grid-cols-[14rem_minmax(0,1fr)]">
        {{-- Roles list --}}
        <div class="space-y-1">
            @foreach ($this->roles as $role)
                <button type="button" wire:click="select({{ $role->id }})" wire:key="role-{{ $role->id }}"
                    @class(['flex h-9 w-full items-center gap-2 rounded-md px-3 text-start text-sm transition-colors', 'bg-selected font-semibold text-selected-fg' => $selectedId === $role->id && ! $isNew, 'font-medium text-fg-secondary hover:bg-hover hover:text-fg' => $selectedId !== $role->id || $isNew])>
                    @if ($role->is_super)
                        <x-icon name="shield" class="size-4" />
                    @endif
                    <span class="flex-1 truncate">{{ $role->name }}</span>
                    <span class="text-xs font-medium tabular-nums opacity-70">{{ $role->users_count }}</span>
                </button>
            @endforeach
            @if ($isNew)
                <div class="flex h-9 items-center rounded-md bg-selected px-3 text-sm font-semibold text-selected-fg">دور جديد</div>
            @endif
        </div>

        {{-- Role editor --}}
        @if ($selectedId || $isNew)
            <form wire:submit="save" class="rounded-xl border border-line p-5 bg-surface">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <x-input-label for="name">اسم الدور</x-input-label>
                        <input wire:model="name" id="name" type="text" placeholder="مدير عام" @disabled(! $editable) class="field h-9">
                        <x-input-error for="name" />
                    </div>
                    <div>
                        <x-input-label for="description">وصف</x-input-label>
                        <input wire:model="description" id="description" type="text" @disabled(! $editable) class="field h-9">
                    </div>
                </div>

                <label class="mt-4 flex items-start gap-2.5 rounded-lg border border-selected-line bg-selected p-3 text-sm">
                    <input type="checkbox" wire:model.live="isSuper" @disabled(! $editable) class="mt-0.5 rounded border-line-strong">
                    <span>
                        <span class="font-semibold text-selected-fg">كل الصلاحيات (مدير النظام)</span>
                        <span class="mt-0.5 block text-xs text-fg-secondary">يتجاوز الجدول تحت. المشاريع الخاصة تبقى لأعضائها فقط.</span>
                    </span>
                </label>
                <x-input-error for="isSuper" />

                <div @class(['mt-4 overflow-hidden rounded-lg border border-line', 'pointer-events-none opacity-40' => $isSuper])>
                    <table class="w-full text-sm">
                        <thead class="bg-subtle text-xs text-fg-secondary">
                            <tr>
                                <th class="px-3 py-2 text-start font-medium">القسم</th>
                                @foreach (\App\Enums\PermissionAction::cases() as $action)
                                    <th class="w-16 px-2 py-2 text-center font-medium">{{ $action->label() }}</th>
                                @endforeach
                                <th class="w-14"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line-soft">
                            @foreach (\App\Enums\Module::cases() as $module)
                                <tr wire:key="module-{{ $module->value }}">
                                    <td class="px-3 py-2.5">
                                        <div class="font-medium text-fg">{{ $module->label() }}</div>
                                        <div class="text-xs text-fg-secondary">{{ $module->hint() }}</div>
                                    </td>
                                    @foreach (\App\Enums\PermissionAction::cases() as $action)
                                        <td class="px-2 py-2.5 text-center">
                                            <input type="checkbox" wire:model="permissions" value="{{ $module->value }}.{{ $action->value }}" @disabled(! $editable)
                                                class="size-4 rounded border-line-strong accent-accent" aria-label="{{ $module->label() }} — {{ $action->label() }}">
                                        </td>
                                    @endforeach
                                    <td class="px-2 text-center">
                                        @if ($editable)
                                            <button type="button" wire:click="toggleModule('{{ $module->value }}')" class="text-xs text-fg-secondary hover:text-fg">الكل</button>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="mt-5 flex items-center gap-2">
                    @if (! $isNew && $this->can(\App\Enums\PermissionAction::Delete))
                        <x-button variant="ghost" size="sm" class="text-rose-600 dark:text-rose-400" wire:click="delete" wire:confirm="تحذف الدور؟" data-confirm-button="حذف الدور">
                            <x-icon name="trash" class="size-4" /> حذف الدور
                        </x-button>
                    @endif
                    @if ($editable)
                        <x-button type="submit" variant="primary" class="ms-auto">حفظ</x-button>
                    @endif
                </div>
            </form>
        @endif
    </div>
</div>
