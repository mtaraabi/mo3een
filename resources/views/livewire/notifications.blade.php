<div class="mx-auto max-w-3xl px-6 py-6">
    <div class="mb-4 flex items-center justify-between">
        <h1 class="text-xl font-semibold text-slate-900 dark:text-slate-100">الإشعارات</h1>
        <x-button size="sm" wire:click="markAllAsRead"><x-icon name="check" class="size-4" /> تحديد الكل كمقروء</x-button>
    </div>

    <div class="divide-y divide-slate-100 dark:divide-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-800">
        @forelse ($notifications as $notification)
            <button type="button" wire:click="openNotification('{{ $notification->id }}')" wire:key="notification-{{ $notification->id }}"
                @class(['flex w-full items-start gap-3 px-4 py-3 text-start hover:bg-slate-50 dark:hover:bg-slate-800/60', 'bg-sky-50/50 dark:bg-sky-500/10' => $notification->unread()])>
                <span @class(['mt-1.5 size-2 shrink-0 rounded-full', 'bg-sky-500' => $notification->unread(), 'bg-transparent' => $notification->read()])></span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm text-slate-800 dark:text-slate-200">{{ $notification->data['message'] ?? '' }}</span>
                    <span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $notification->data['project_name'] ?? '' }} · {{ $notification->created_at->diffForHumans() }}</span>
                </span>
            </button>
        @empty
            <div class="p-10 text-center text-sm text-slate-500 dark:text-slate-400">ما عندك إشعارات. بيوصلك إشعار لما تنسند لك مهمة أو أحد يشير لك.</div>
        @endforelse
    </div>

    <div class="mt-4">{{ $notifications->links() }}</div>
</div>
