@props(['active' => false])

<button type="button" {{ $attributes->class(['flex w-full items-center gap-2 px-3 py-1.5 text-start text-sm hover:bg-slate-50', 'font-medium text-slate-900' => $active, 'text-slate-700' => ! $active]) }}>{{ $slot }}</button>
