{{-- The Teamras wordmark. Height comes from the caller (e.g. class="h-8"); the "dark" class on <html> picks the version. --}}
<span {{ $attributes->class(['inline-flex shrink-0']) }}>
    <img src="{{ asset('images/logo-light.webp') }}" alt="تيمراس" width="600" height="192" class="h-full w-auto dark:hidden">
    <img src="{{ asset('images/logo-dark.webp') }}" alt="تيمراس" width="600" height="192" class="hidden h-full w-auto dark:block">
</span>
