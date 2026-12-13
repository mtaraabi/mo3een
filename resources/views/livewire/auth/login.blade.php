<div class="w-full max-w-sm">
    <div class="mb-6 flex flex-col items-center gap-2">
        <span class="flex size-11 items-center justify-center rounded-xl bg-primary-600 text-lg font-semibold text-white">م</span>
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">معين</h1>
        <p class="text-sm text-slate-500 dark:text-slate-400">إدارة مهام رواد الترميز</p>
    </div>

    <form wire:submit="login" class="space-y-4 rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 p-6">
        <div>
            <x-input-label for="email">البريد الإلكتروني</x-input-label>
            <input wire:model="email" id="email" type="email" autocomplete="username" dir="ltr" autofocus
                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:ring-0 focus:outline-none">
            <x-input-error for="email" />
        </div>

        <div>
            <x-input-label for="password">كلمة المرور</x-input-label>
            <input wire:model="password" id="password" type="password" autocomplete="current-password" dir="ltr"
                class="w-full rounded-lg border border-slate-300 dark:border-slate-700 px-3 py-2 text-sm focus:border-slate-500 dark:focus:border-slate-500 focus:ring-0 focus:outline-none">
            <x-input-error for="password" />
        </div>

        <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
            <input wire:model="remember" type="checkbox" class="rounded border-slate-300 dark:border-slate-700">
            تذكرني
        </label>

        <x-button type="submit" variant="primary" class="w-full">
            <span wire:loading.remove wire:target="login">دخول</span>
            <span wire:loading wire:target="login">جاري الدخول…</span>
        </x-button>
    </form>
</div>
