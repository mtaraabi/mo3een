@props(['for'])

@error($for)
    <p {{ $attributes->class(['mt-1 text-xs text-rose-600']) }}>{{ $message }}</p>
@enderror
