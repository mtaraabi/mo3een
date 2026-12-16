@props(['user', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'size-6 text-[10px]',
        'md' => 'size-7 text-xs',
        'lg' => 'size-9 text-sm',
    ];
@endphp

<span title="{{ $user->name }}" {{ $attributes->class(['avatar', $sizes[$size], $user->avatarClasses()]) }}>{{ $user->initials() }}</span>
