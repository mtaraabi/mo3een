<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name') }}</title>
        @include('partials.theme-script')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="h-full bg-white dark:bg-slate-950 font-sans text-slate-800 dark:text-slate-200 antialiased">
        <div x-data="{ sidebarOpen: false }" class="flex h-screen overflow-hidden">
            <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-slate-900/40 dark:bg-black/60 lg:hidden" @click="sidebarOpen = false"></div>

            {{-- One sidebar: fixed and sliding on small screens, in the page flow on large ones. --}}
            <div class="fixed inset-y-0 start-0 z-50 translate-x-full transition-transform duration-200 lg:static lg:h-full lg:translate-x-0"
                :class="{ '!translate-x-0': sidebarOpen }">
                <x-sidebar />
            </div>

            <main class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <div class="flex items-center gap-2 border-b border-slate-200 dark:border-slate-800 px-4 py-2 lg:hidden">
                    <button type="button" @click="sidebarOpen = true" class="rounded p-1.5 text-slate-600 dark:text-slate-400 hover:bg-slate-100 dark:hover:bg-slate-800" aria-label="القائمة">
                        <x-icon name="menu" />
                    </button>
                    <span class="text-sm font-semibold">معين</span>
                </div>

                <div class="flex-1 overflow-y-auto">
                    {{ $slot }}
                </div>
            </main>
        </div>

        <div x-data="{ toasts: @js(session('toast') ? [['id' => 1, 'message' => session('toast')]] : []) }"
            x-init="if (toasts.length) setTimeout(() => toasts.shift(), 3500)"
            @toast.window="toasts.push({ id: Date.now() + Math.random(), message: $event.detail.message }); setTimeout(() => toasts.shift(), 3500)"
            class="pointer-events-none fixed bottom-4 start-1/2 z-[60] flex -translate-x-1/2 flex-col items-center gap-2 rtl:translate-x-1/2">
            <template x-for="toast in toasts" :key="toast.id">
                <div x-text="toast.message" class="rounded-lg bg-slate-900 px-4 py-2 text-sm text-white shadow-lg dark:bg-slate-100 dark:text-slate-900"></div>
            </template>
        </div>

        @livewireScripts
    </body>
</html>
