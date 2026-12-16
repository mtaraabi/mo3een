@props(['user', 'size' => 'md'])

@php
    $sizes = [
        'sm' => ['size-6 text-[10px]', 24],
        'md' => ['size-7 text-xs', 28],
        'lg' => ['size-9 text-sm', 36],
        'xl' => ['size-20 text-2xl', 80],
    ];
    [$classes, $pixels] = $sizes[$size];
    $url = $user->avatarUrl();
@endphp

@if ($url)
    <img src="{{ $url }}" alt="{{ $user->name }}" title="{{ $user->name }}" width="{{ $pixels }}" height="{{ $pixels }}" loading="lazy" decoding="async"
        {{ $attributes->class(['avatar bg-soft object-cover', $classes]) }}>
@else
    <span title="{{ $user->name }}" {{ $attributes->class(['avatar', $classes, $user->avatarClasses()]) }}>{{ $user->initials() }}</span>
@endif
