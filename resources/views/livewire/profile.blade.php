<div class="mx-auto max-w-2xl px-6 py-6">
    <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">حسابي</h1>

    <form wire:submit="saveProfile" class="mt-6 space-y-4 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="name">الاسم</x-input-label>
                <input wire:model="name" id="name" type="text" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="name" />
            </div>
            <div>
                <x-input-label for="username">اسم الإشارة (@)</x-input-label>
                <input wire:model="username" id="username" type="text" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="username" />
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">زملاؤك يكتبون {{ '@'.(auth()->user()->mentionHandle()) }} عشان يوصلك إشعار.</p>
            </div>
        </div>
        <div class="text-sm text-slate-500 dark:text-slate-400">البريد: <span dir="ltr">{{ auth()->user()->email }}</span> · الدور: {{ auth()->user()->role?->name ?? 'بدون دور' }}</div>
        <div class="flex justify-end">
            <x-button type="submit" variant="primary">حفظ</x-button>
        </div>
    </form>

    <form wire:submit="changePassword" class="mt-6 space-y-4 rounded-xl border border-slate-200 dark:border-slate-800 p-5">
        <h2 class="font-semibold text-slate-900 dark:text-slate-100">تغيير كلمة المرور</h2>
        <div>
            <x-input-label for="currentPassword">كلمة المرور الحالية</x-input-label>
            <input wire:model="currentPassword" id="currentPassword" type="password" dir="ltr" autocomplete="current-password" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
            <x-input-error for="currentPassword" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="password">كلمة المرور الجديدة</x-input-label>
                <input wire:model="password" id="password" type="password" dir="ltr" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
                <x-input-error for="password" />
            </div>
            <div>
                <x-input-label for="passwordConfirmation">تأكيدها</x-input-label>
                <input wire:model="passwordConfirmation" id="passwordConfirmation" type="password" dir="ltr" autocomplete="new-password" class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:outline-none">
            </div>
        </div>
        <div class="flex justify-end">
            <x-button type="submit" variant="primary">تغيير كلمة المرور</x-button>
        </div>
    </form>
</div>
