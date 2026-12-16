<div class="mx-auto max-w-2xl px-6 py-7 lg:px-8">
    <h1 class="text-title font-semibold text-fg">حسابي</h1>

    <div class="mt-6 flex items-center gap-4 rounded-xl border border-line p-5 bg-surface">
        <div class="relative shrink-0">
            <x-avatar :user="auth()->user()" size="xl" class="!ring-0" />
            <div wire:loading.flex wire:target="photo, removePhoto" class="absolute inset-0 items-center justify-center rounded-full bg-surface/70">
                <span class="size-5 animate-spin rounded-full border-2 border-accent border-t-transparent"></span>
            </div>
        </div>
        <div class="min-w-0 flex-1">
            <h2 class="font-semibold text-fg">الصورة الشخصية</h2>
            <p class="mt-1 text-xs text-fg-secondary">تظهر لزملائك في المهام والتعليقات. JPG أو PNG أو WebP، حدها {{ round(config('avatars.max_kb') / 1024) }} ميجا.</p>
            {{-- Listing only these types makes iPhone send HEIC photos as JPEG, which the server can read. --}}
            <div x-data class="mt-3 flex flex-wrap items-center gap-2">
                <input x-ref="photoInput" wire:model="photo" type="file" accept="image/jpeg,image/png,image/webp" class="hidden">
                <x-button size="sm" x-on:click="$refs.photoInput.click()" wire:loading.attr="disabled" wire:target="photo, removePhoto">
                    {{ auth()->user()->avatar_path ? 'تغيير الصورة' : 'إضافة صورة' }}
                </x-button>
                @if (auth()->user()->avatar_path)
                    <x-button size="sm" variant="ghost" wire:click="removePhoto" wire:loading.attr="disabled" wire:target="photo, removePhoto">حذف الصورة</x-button>
                @endif
            </div>
            <x-input-error for="photo" />
        </div>
    </div>

    <form wire:submit="saveProfile" class="mt-6 space-y-4 rounded-xl border border-line p-5 bg-surface">
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="name">الاسم</x-input-label>
                <input wire:model="name" id="name" type="text" class="field h-9">
                <x-input-error for="name" />
            </div>
            <div>
                <x-input-label for="username">اسم الإشارة (@)</x-input-label>
                <input wire:model="username" id="username" type="text" class="field h-9">
                <x-input-error for="username" />
                <p class="mt-1 text-xs text-fg-secondary">زملاؤك يكتبون {{ '@'.(auth()->user()->mentionHandle()) }} عشان يوصلك إشعار.</p>
            </div>
        </div>
        <div class="text-sm text-fg-secondary">البريد: <span dir="ltr">{{ auth()->user()->email }}</span> · الدور: {{ auth()->user()->role?->name ?? 'بدون دور' }}</div>
        <div class="flex justify-end">
            <x-button type="submit" variant="primary">حفظ</x-button>
        </div>
    </form>

    <form wire:submit="changePassword" class="mt-6 space-y-4 rounded-xl border border-line p-5 bg-surface">
        <h2 class="font-semibold text-fg">تغيير كلمة المرور</h2>
        <div>
            <x-input-label for="currentPassword">كلمة المرور الحالية</x-input-label>
            <input wire:model="currentPassword" id="currentPassword" type="password" dir="ltr" autocomplete="current-password" class="field h-9">
            <x-input-error for="currentPassword" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            <div>
                <x-input-label for="password">كلمة المرور الجديدة</x-input-label>
                <input wire:model="password" id="password" type="password" dir="ltr" autocomplete="new-password" class="field h-9">
                <x-input-error for="password" />
            </div>
            <div>
                <x-input-label for="passwordConfirmation">تأكيدها</x-input-label>
                <input wire:model="passwordConfirmation" id="passwordConfirmation" type="password" dir="ltr" autocomplete="new-password" class="field h-9">
            </div>
        </div>
        <div class="flex justify-end">
            <x-button type="submit" variant="primary">تغيير كلمة المرور</x-button>
        </div>
    </form>
</div>
