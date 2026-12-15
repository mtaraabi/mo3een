<div class="w-full max-w-sm">
    <div class="mb-6 flex flex-col items-center gap-2">
        <span class="flex size-11 items-center justify-center rounded-xl bg-action text-lg font-semibold text-white">م</span>
        <h1 class="text-title font-semibold text-fg">معين</h1>
        <p class="text-sm text-fg-secondary">إدارة مهام رواد الترميز</p>
    </div>

    <form wire:submit="login" class="space-y-4 rounded-xl border border-line bg-surface p-6">
        <div>
            <x-input-label for="email">البريد الإلكتروني</x-input-label>
            <input wire:model="email" id="email" type="email" autocomplete="username" dir="ltr" autofocus
                class="field h-9">
            <x-input-error for="email" />
        </div>

        <div>
            <x-input-label for="password">كلمة المرور</x-input-label>
            <input wire:model="password" id="password" type="password" autocomplete="current-password" dir="ltr"
                class="field h-9">
            <x-input-error for="password" />
        </div>

        <label class="flex items-center gap-2 text-sm text-fg-secondary">
            <input wire:model="remember" type="checkbox" class="rounded border-line-strong">
            تذكرني
        </label>

        <x-button type="submit" variant="primary" class="w-full">
            <span wire:loading.remove wire:target="login">دخول</span>
            <span wire:loading wire:target="login">جاري الدخول…</span>
        </x-button>
    </form>
</div>
