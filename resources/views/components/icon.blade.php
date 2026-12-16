@props(['name'])

{{-- Outline icon from the page's sprite (see App\Support\Icons). Pass a size-* class to change its size (default 20px).
     In long lists use the cheaper @icon('name', 'classes') directive. --}}
<svg {{ $attributes->class(['ic', 'ic-bold' => $name === 'grip', 'size-5' => ! str_contains((string) $attributes->get('class'), 'size-')]) }} aria-hidden="true"><use href="#i-{{ $name }}" /></svg>
