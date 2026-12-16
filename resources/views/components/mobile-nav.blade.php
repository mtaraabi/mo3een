@if ($part === 'top')
    {{-- Phone top bar: app color, runs under the status bar of the installed app. --}}
    <header class="shrink-0 bg-appbar pt-[env(safe-area-inset-top)] text-white lg:hidden">
        <div class="flex h-14 items-center gap-1 px-2">
            <button type="button" @click="sidebarOpen = true" class="flex size-11 items-center justify-center rounded-xl text-white/90 transition-colors active:bg-white/15" aria-label="القائمة">
                <x-icon name="menu" class="size-6" />
            </button>
            <a href="{{ route('my-tasks') }}" wire:navigate class="flex h-full items-center" aria-label="الرئيسية">
                <img src="{{ asset('images/logo-dark.webp') }}" alt="تيمراس" width="600" height="192" class="h-7 w-auto">
            </a>
            <a href="{{ route('notifications') }}" wire:navigate class="relative ms-auto flex size-11 items-center justify-center rounded-xl text-white/90 transition-colors active:bg-white/15" aria-label="الإشعارات">
                <x-icon name="bell" class="size-6" />
                @if ($unreadCount > 0)
                    <span class="absolute top-1.5 end-1.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-white px-1 text-[11px] font-bold tabular-nums text-primary-700 ring-2 ring-appbar">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                @endif
            </a>
        </div>
    </header>
@else
    {{-- Phone tab bar: the main places one thumb away. "More" is the menu button in the top bar. --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-line bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md lg:hidden" aria-label="التنقل الرئيسي">
        <div class="grid h-16" style="grid-template-columns: repeat({{ count($tabs()) }}, minmax(0, 1fr))">
            @foreach ($tabs() as $tab)
                <a href="{{ $tab['url'] }}" wire:navigate @class([
                    'relative flex flex-col items-center justify-center gap-1 text-[11px] font-medium transition-colors active:bg-hover',
                    'text-accent' => $tab['active'],
                    'text-fg-secondary' => ! $tab['active'],
                ]) @if ($tab['active']) aria-current="page" @endif>
                    <span class="relative">
                        <x-icon :name="$tab['icon']" @class(['size-6', 'ic-strong' => $tab['active']]) />
                        @if ($tab['badge'] > 0)
                            <span @class([
                                'absolute -top-1.5 -end-2.5 inline-flex h-[18px] min-w-[18px] items-center justify-center rounded-full px-1 text-[10px] font-bold tabular-nums text-white ring-2 ring-surface',
                                'bg-rose-500' => $tab['tone'] === 'rose',
                                'bg-action' => $tab['tone'] === 'action',
                            ])>{{ $tab['badge'] > 99 ? '99+' : $tab['badge'] }}</span>
                        @endif
                    </span>
                    {{ $tab['label'] }}
                    @if ($tab['active'])
                        <span class="absolute inset-x-6 top-0 h-0.5 rounded-full bg-accent"></span>
                    @endif
                </a>
            @endforeach
        </div>
    </nav>
@endif
