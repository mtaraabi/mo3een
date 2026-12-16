{{-- Teamras favicons and app icons. The light/dark favicon follows the browser's color scheme; favicon.ico is the fallback. --}}
<link rel="icon" href="{{ asset('favicon.ico') }}?v=1" sizes="any">
<link rel="icon" href="{{ asset('icons/favicon-32x32.png') }}?v=1" type="image/png" sizes="32x32">
<link rel="icon" href="{{ asset('icons/favicon.svg') }}?v=1" type="image/svg+xml">
<link rel="icon" href="{{ asset('icons/favicon-light.svg') }}?v=1" type="image/svg+xml" media="(prefers-color-scheme: light)">
<link rel="icon" href="{{ asset('icons/favicon-dark.svg') }}?v=1" type="image/svg+xml" media="(prefers-color-scheme: dark)">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}?v=1" sizes="180x180">
<link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
<meta name="application-name" content="{{ config('app.name') }}">
<meta name="apple-mobile-web-app-title" content="{{ config('app.name') }}">

{{-- Installed on a phone's home screen: open full screen, with the status bar over our colored top bar.
     theme-color is kept in step with the light/dark choice by resources/js/app-shell.js. --}}
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="theme-color" content="#3F65C5">
@foreach (\App\Support\SplashScreens::all() as $splash)
    <link rel="apple-touch-startup-image" href="{{ asset('splash/'.$splash['file']) }}" media="{{ $splash['media'] }}">
@endforeach
