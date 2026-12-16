{{-- Every icon path once; <x-icon> points at these with <use>. --}}
<svg xmlns="http://www.w3.org/2000/svg" class="hidden" aria-hidden="true">
    @foreach (\App\Support\Icons::PATHS as $iconName => $iconPath)
        <symbol id="i-{{ $iconName }}" viewBox="0 0 24 24"><path d="{{ $iconPath }}" /></symbol>
    @endforeach
</svg>
