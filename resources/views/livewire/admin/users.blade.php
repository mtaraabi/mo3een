<div class="mx-auto max-w-5xl px-6 py-6">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">المستخدمين</h1>
        <div class="relative ms-auto">
            <x-icon name="search" class="pointer-events-none absolute start-2.5 top-2 size-4 text-slate-400 dark:text-slate-500" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="بحث بالاسم أو البريد" class="h-8 w-56 rounded-lg border border-slate-200 dark:border-slate-800 ps-8 pe-3 text-sm focus:border-slate-400 dark:focus:border-slate-500 focus:outline-none">
        </div>
        @if ($this->can(\App\Enums\PermissionAction::Create))
            <x-button variant="primary" size="sm" wire:click="create"><x-icon name="plus" class="size-4" /> مستخدم جديد</x-button>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-slate-900/60 text-xs text-slate-500 dark:text-slate-400">
                <tr>
                    <th class="px-4 py-2.5 text-start font-medium">الاسم</th>
                    <th class="px-4 py-2.5 text-start font-medium">البريد</th>
                    <th class="px-4 py-2.5 text-start font-medium">الدور</th>
                    <th class="px-4 py-2.5 text-start font-medium">الحالة</th>
                    <th class="w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                @foreach ($this->users as $user)
                    <tr wire:key="user-{{ $user->id }}" @class(['opacity-50' => ! $user->is_active])>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2.5">
                                <x-avatar :user="$user" class="ring-0" />
                                <div>
                                    <div class="font-medium text-slate-800 dark:text-slate-200">{{ $user->name }}</div>
                                    <div class="text-xs text-slate-400 dark:text-slate-500">{{ '@'.$user->mentionHandle() }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-slate-600 dark:text-slate-400" dir="ltr">{{ $user->email }}</td>
                        <td class="px-4 py-2.5">
                            <span @class(['rounded-full px-2 py-0.5 text-xs', 'bg-violet-100 dark:bg-violet-500/15 text-violet-800 dark:text-violet-300' => $user->role?->is_super, 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300' => ! $user->role?->is_super])>{{ $user->role?->name ?? 'بدون دور' }}</span>
                        </td>
                        <td class="px-4 py-2.5 text-xs">{{ $user->is_active ? 'فعّال' : 'موقوف' }}</td>
                        <td class="px-4 py-2.5 text-end">
                            @if ($this->can(\App\Enums\PermissionAction::Update))
                                <button type="button" wire:click="edit({{ $user->id }})" class="rounded p-1.5 text-slate-400 dark:text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-slate-200" aria-label="تعديل">
                                    <x-icon name="pencil" class="size-4" />
                                </button>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <x-modal name="showForm" :title="$editingId ? 'تعديل مستخدم' : 'مستخدم جديد'">
        <form wire:submit="save" class="space-y-4">
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <x-input-label for="name">الاسم</x-input-label>
                    <input wire:model="name" id="name" type="text" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                    <x-input-error for="name" />
                </div>
                <div>
                    <x-input-label for="username">اسم الإشارة (@)</x-input-label>
                    <input wire:model="username" id="username" type="text" placeholder="فيصل" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                    <x-input-error for="username" />
                </div>
            </div>
            <div>
                <x-input-label for="email">البريد الإلكتروني</x-input-label>
                <input wire:model="email" id="email" type="email" dir="ltr" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="email" />
            </div>
            <div>
                <x-input-label for="password">كلمة المرور {{ $editingId ? '(اتركها فاضية إذا ما تبي تغيرها)' : '' }}</x-input-label>
                <input wire:model="password" id="password" type="password" dir="ltr" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="password" />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <x-input-label for="roleId">الدور</x-input-label>
                    <select wire:model="roleId" id="roleId" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm">
                        <option value="">اختر الدور…</option>
                        @foreach ($this->roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="roleId" />
                </div>
                <label class="flex items-center gap-2 pt-6 text-sm">
                    <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 dark:border-slate-700"> الحساب فعّال
                </label>
            </div>
            <x-input-error for="isActive" />
            <div class="flex justify-end gap-2">
                <x-button wire:click="$set('showForm', false)">إلغاء</x-button>
                <x-button type="submit" variant="primary">حفظ</x-button>
            </div>
        </form>
    </x-modal>
</div>
