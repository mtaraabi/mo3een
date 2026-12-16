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
    <body class="min-h-screen bg-subtle font-sans text-fg antialiased">
    @include('partials.icon-sprite')
        <div class="flex min-h-screen items-center justify-center p-4">
            {{ $slot }}
        </div>
        @livewireScripts
    </body>
</html>
