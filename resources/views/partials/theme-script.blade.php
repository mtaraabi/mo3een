{{-- Sets the "dark" class on <html> before the page paints, so there is no white flash. --}}
<script>
    (() => {
        if (window.applyTheme) {
            return;
        }

        const media = window.matchMedia('(prefers-color-scheme: dark)');

        window.applyTheme = (choice) => {
            window.currentTheme = choice;
            const dark = choice === 'dark' || (choice === 'system' && media.matches);
            document.documentElement.classList.toggle('dark', dark);
        };

        window.applyTheme(@js((auth()->user()?->theme ?? \App\Enums\Theme::System)->value));

        media.addEventListener('change', () => {
            if (window.currentTheme === 'system') {
                window.applyTheme('system');
            }
        });

        // wire:navigate swaps the page without a reload and resets <html>; put the theme back
        // right after the swap (before paint) so the page doesn't flash white.
        document.addEventListener('livewire:navigating', (event) => {
            event.detail.onSwap(() => window.applyTheme(window.currentTheme));
        });
    })();
</script>
