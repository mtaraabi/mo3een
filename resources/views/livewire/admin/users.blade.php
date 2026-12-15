<div class="mx-auto max-w-5xl px-6 py-7 lg:px-8">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <h1 class="text-title font-semibold text-fg">المستخدمين</h1>
        <div class="relative ms-auto">
            <x-icon name="search" class="pointer-events-none absolute start-3 top-2.5 size-4 text-fg-muted" />
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="بحث بالاسم أو البريد" class="field h-9 w-64 ps-9">
        </div>
        @if ($this->can(\App\Enums\PermissionAction::Create))
            <x-button variant="primary" size="sm" wire:click="create"><x-icon name="plus" class="size-4" /> مستخدم جديد</x-button>
        @endif
    </div>

    <div class="overflow-hidden rounded-xl border border-line bg-surface">
        <table class="w-full text-sm">
            <thead class="bg-subtle text-xs text-fg-secondary">
                <tr>
                    <th class="px-4 py-2.5 text-start font-medium">الاسم</th>
                    <th class="px-4 py-2.5 text-start font-medium">البريد</th>
                    <th class="px-4 py-2.5 text-start font-medium">الدور</th>
                    <th class="px-4 py-2.5 text-start font-medium">الحالة</th>
                    <th class="w-16"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line-soft">
                @foreach ($this->users as $user)
                    <tr wire:key="user-{{ $user->id }}" @class(['opacity-50' => ! $user->is_active])>
                        <td class="px-4 py-2.5">
                            <div class="flex items-center gap-2.5">
                                <x-avatar :user="$user" class="ring-0" />
                                <div>
                                    <div class="font-medium text-fg">{{ $user->name }}</div>
                                    <div class="text-xs text-fg-secondary">{{ '@'.$user->mentionHandle() }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-2.5 text-fg-secondary" dir="ltr">{{ $user->email }}</td>
                        <td class="px-4 py-2.5">
                            <span @class(['inline-flex h-6 items-center rounded-md px-2 text-xs font-medium', 'bg-selected text-selected-fg' => $user->role?->is_super, 'bg-soft text-fg-secondary' => ! $user->role?->is_super])>{{ $user->role?->name ?? 'بدون دور' }}</span>
                        </td>
                        <td class="px-4 py-2.5"><span class="inline-flex items-center gap-1.5 text-xs font-medium text-fg-secondary"><span @class(['size-1.5 rounded-full', 'bg-emerald-500' => $user->is_active, 'bg-fg-muted' => ! $user->is_active])></span>{{ $user->is_active ? 'فعّال' : 'موقوف' }}</span></td>
                        <td class="px-4 py-2.5 text-end">
                            @if ($this->can(\App\Enums\PermissionAction::Update))
                                <button type="button" wire:click="edit({{ $user->id }})" class="rounded p-1.5 text-fg-muted hover:bg-hover hover:text-fg" aria-label="تعديل">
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
                    <input wire:model="name" id="name" type="text" class="field h-9">
                    <x-input-error for="name" />
                </div>
                <div>
                    <x-input-label for="username">اسم الإشارة (@)</x-input-label>
                    <input wire:model="username" id="username" type="text" placeholder="فيصل" class="field h-9">
                    <x-input-error for="username" />
                </div>
            </div>
            <div>
                <x-input-label for="email">البريد الإلكتروني</x-input-label>
                <input wire:model="email" id="email" type="email" dir="ltr" class="field h-9">
                <x-input-error for="email" />
            </div>
            <div>
                <x-input-label for="password">كلمة المرور {{ $editingId ? '(اتركها فاضية إذا ما تبي تغيرها)' : '' }}</x-input-label>
                <input wire:model="password" id="password" type="password" dir="ltr" autocomplete="new-password" class="field h-9">
                <x-input-error for="password" />
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <x-input-label for="roleId">الدور</x-input-label>
                    <select wire:model="roleId" id="roleId" class="field h-9">
                        <option value="">اختر الدور…</option>
                        @foreach ($this->roles as $role)
                            <option value="{{ $role->id }}">{{ $role->name }}</option>
                        @endforeach
                    </select>
                    <x-input-error for="roleId" />
                </div>
                <label class="flex items-center gap-2 pt-6 text-sm">
                    <input type="checkbox" wire:model="isActive" class="rounded border-line-strong"> الحساب فعّال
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
