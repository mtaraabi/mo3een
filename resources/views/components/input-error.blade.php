@props(['for'])

@error($for)
    <p {{ $attributes->class(['mt-1 text-xs text-rose-600 dark:text-rose-400']) }}>{{ $message }}</p>
@enderror
