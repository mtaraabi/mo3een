@props(['status'])

<span {{ $attributes->class(['inline-flex items-center gap-1 whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium', $status->badgeClasses()]) }}>{{ $status->label() }}{{ $slot }}</span>
