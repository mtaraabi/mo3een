@props(['status'])

{{-- Status pill: tinted background + text, with a dot so it isn't color alone. --}}
<span {{ $attributes->class(['inline-flex h-6 items-center gap-1.5 whitespace-nowrap rounded-md px-2 text-xs font-medium', $status->badgeClasses()]) }}><span class="size-1.5 shrink-0 rounded-full bg-current opacity-70"></span>{{ $status->label() }}{{ $slot }}</span>
