@php
    $editable = $isNew ? $this->can(\App\Enums\PermissionAction::Create) : $this->can(\App\Enums\PermissionAction::Update);
@endphp

<div class="mx-auto max-w-5xl px-6 py-6">
    <div class="mb-5 flex items-center justify-between">
        <div>
            <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">الأدوار والصلاحيات</h1>
            <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">كل دور له جدول: وش يقدر يعرض ويضيف ويعدل ويحذف في كل قسم من النظام.</p>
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
                    @class(['flex w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm', 'bg-primary-600 text-white' => $selectedId === $role->id && ! $isNew, 'hover:bg-slate-100 dark:hover:bg-slate-800' => $selectedId !== $role->id || $isNew])>
                    @if ($role->is_super)
                        <x-icon name="shield" class="size-4" />
                    @endif
                    <span class="flex-1 truncate">{{ $role->name }}</span>
                    <span class="text-xs opacity-60">{{ $role->users_count }}</span>
                </button>
            @endforeach
            @if ($isNew)
                <div class="rounded-lg bg-primary-600 px-3 py-2 text-sm text-white">دور جديد</div>
            @endif
        </div>

        {{-- Role editor --}}
        @if ($selectedId || $isNew)
            <form wire:submit="save" class="rounded-xl border border-slate-200 dark:border-slate-800 p-5">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <x-input-label for="name">اسم الدور</x-input-label>
                        <input wire:model="name" id="name" type="text" placeholder="مدير عام" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                        <x-input-error for="name" />
                    </div>
                    <div>
                        <x-input-label for="description">وصف</x-input-label>
                        <input wire:model="description" id="description" type="text" @disabled(! $editable) class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                    </div>
                </div>

                <label class="mt-4 flex items-start gap-2 rounded-lg bg-violet-50 dark:bg-violet-500/10 p-3 text-sm">
                    <input type="checkbox" wire:model.live="isSuper" @disabled(! $editable) class="mt-0.5 rounded border-slate-300 dark:border-slate-700">
                    <span>
                        <span class="font-medium text-violet-900 dark:text-violet-200">كل الصلاحيات (مدير النظام)</span>
                        <span class="block text-xs text-violet-700 dark:text-violet-400">يتجاوز الجدول تحت. المشاريع الخاصة تبقى لأعضائها فقط.</span>
                    </span>
                </label>
                <x-input-error for="isSuper" />

                <div @class(['mt-4 overflow-hidden rounded-lg border border-slate-200 dark:border-slate-800', 'pointer-events-none opacity-40' => $isSuper])>
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-900/60 text-xs text-slate-500 dark:text-slate-400">
                            <tr>
                                <th class="px-3 py-2 text-start font-medium">القسم</th>
                                @foreach (\App\Enums\PermissionAction::cases() as $action)
                                    <th class="w-16 px-2 py-2 text-center font-medium">{{ $action->label() }}</th>
                                @endforeach
                                <th class="w-14"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @foreach (\App\Enums\Module::cases() as $module)
                                <tr wire:key="module-{{ $module->value }}">
                                    <td class="px-3 py-2.5">
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $module->label() }}</div>
                                        <div class="text-[11px] text-slate-400 dark:text-slate-500">{{ $module->hint() }}</div>
                                    </td>
                                    @foreach (\App\Enums\PermissionAction::cases() as $action)
                                        <td class="px-2 py-2.5 text-center">
                                            <input type="checkbox" wire:model="permissions" value="{{ $module->value }}.{{ $action->value }}" @disabled(! $editable)
                                                class="size-4 rounded border-slate-300 dark:border-slate-700 accent-primary-600" aria-label="{{ $module->label() }} — {{ $action->label() }}">
                                        </td>
                                    @endforeach
                                    <td class="px-2 text-center">
                                        @if ($editable)
                                            <button type="button" wire:click="toggleModule('{{ $module->value }}')" class="text-[11px] text-slate-400 dark:text-slate-500 hover:text-slate-800 dark:hover:text-slate-100">الكل</button>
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
