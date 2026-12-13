@props(['user', 'size' => 'md'])

@php
    $sizes = [
        'sm' => 'size-6 text-[10px]',
        'md' => 'size-7 text-xs',
        'lg' => 'size-9 text-sm',
    ];
@endphp

<span title="{{ $user->name }}" {{ $attributes->class(['inline-flex shrink-0 items-center justify-center rounded-full font-medium ring-2 ring-white dark:ring-slate-900', $sizes[$size], $user->avatarClasses()]) }}>{{ $user->initials() }}</span>
