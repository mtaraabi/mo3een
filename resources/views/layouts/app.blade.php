<!DOCTYPE html>
<html lang="ar" dir="rtl">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ isset($title) ? $title.' — ' : '' }}{{ config('app.name') }}</title>
        @include('partials.favicons')
        @include('partials.theme-script')
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="h-full bg-canvas font-sans text-sm text-fg antialiased">
    @include('partials.icon-sprite')
        <div x-data="{ sidebarOpen: false }" class="flex h-screen overflow-hidden">
            <div x-cloak x-show="sidebarOpen" x-transition.opacity class="fixed inset-0 z-40 bg-overlay lg:hidden" @click="sidebarOpen = false"></div>

            {{-- One sidebar: fixed and sliding on small screens, in the page flow on large ones. --}}
            <div class="fixed inset-y-0 start-0 z-50 translate-x-full transition-transform duration-200 lg:static lg:h-full lg:translate-x-0"
                :class="{ '!translate-x-0': sidebarOpen }">
                <x-sidebar />
            </div>

            <main class="flex min-w-0 flex-1 flex-col overflow-hidden">
                <x-mobile-nav part="top" />

                <div class="flex-1 overflow-y-auto pb-[calc(4rem+env(safe-area-inset-bottom))] lg:pb-0">
                    {{ $slot }}
                </div>
            </main>

            <x-mobile-nav />
        </div>

        {{-- One-time hint on phones: install the app to the home screen. --}}
        <div x-data="installHint" x-cloak x-show="visible" x-transition.opacity
            class="fixed inset-x-3 bottom-[calc(4.75rem+env(safe-area-inset-bottom))] z-40 flex items-start gap-3 rounded-2xl border border-line bg-surface p-3.5 shadow-xl lg:hidden">
            <img src="{{ asset('icons/icon-192.png') }}" alt="" class="size-11 shrink-0 rounded-xl">
            <div class="min-w-0 flex-1">
                <div class="text-sm font-semibold text-fg">ثبّت تيمراس على جوالك</div>
                <p class="mt-0.5 text-meta leading-5 text-fg-secondary" x-show="! canPrompt">من زر المشاركة <x-icon name="share" class="inline size-4 align-text-bottom" /> اختر «إضافة إلى الشاشة الرئيسية»، ويفتح لك مثل التطبيق.</p>
                <p class="mt-0.5 text-meta leading-5 text-fg-secondary" x-show="canPrompt">يفتح بشاشة كاملة مثل التطبيق، وأسرع من المتصفح.</p>
                <button type="button" x-show="canPrompt" @click="install()" class="mt-2.5 inline-flex h-9 items-center rounded-lg bg-action px-4 text-sm font-medium text-white">تثبيت</button>
            </div>
            <button type="button" @click="dismiss()" class="-m-1 flex size-9 items-center justify-center rounded-lg text-fg-muted active:bg-hover" aria-label="إغلاق">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <div x-data="{ toasts: @js(session('toast') ? [['id' => 1, 'message' => session('toast')]] : []) }"
            x-init="if (toasts.length) setTimeout(() => toasts.shift(), 3500)"
            @toast.window="toasts.push({ id: Date.now() + Math.random(), message: $event.detail.message }); setTimeout(() => toasts.shift(), 3500)"
            class="pointer-events-none fixed bottom-[calc(5rem+env(safe-area-inset-bottom))] start-1/2 lg:bottom-4 z-[60] flex -translate-x-1/2 flex-col items-center gap-2 rtl:translate-x-1/2">
            <template x-for="toast in toasts" :key="toast.id">
                <div x-text="toast.message" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                    class="rounded-lg bg-fg px-4 py-2.5 text-sm font-medium text-canvas shadow-lg"></div>
            </template>
        </div>

        @livewireScripts
    </body>
</html>
