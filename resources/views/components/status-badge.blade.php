@props(['status'])

{{-- Status pill: tinted background + text, with a dot so it isn't color alone. --}}
<span {{ $attributes->class(['badge', $status->badgeClasses()]) }}><span class="badge-dot"></span>{{ $status->label() }}{{ $slot }}</span>
