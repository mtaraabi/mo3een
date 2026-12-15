@props(['active' => false])

<button type="button" {{ $attributes->class(['flex h-8 w-full items-center gap-2 rounded-md px-2.5 text-start text-sm transition-colors duration-100 hover:bg-hover [&_svg]:shrink-0', 'font-medium text-selected-fg' => $active, 'text-fg' => ! $active]) }}>{{ $slot }}</button>
