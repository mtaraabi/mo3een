@props(['users', 'max' => 3, 'size' => 'sm'])

<span {{ $attributes->class(['flex items-center -space-x-1.5 space-x-reverse']) }}>
    @foreach ($users->take($max) as $user)
        <x-avatar :user="$user" :size="$size" wire:key="avatar-{{ $user->id }}" />
    @endforeach
    @if ($users->count() > $max)
        <span class="inline-flex size-6 items-center justify-center rounded-full bg-soft text-[10px] text-fg-secondary ring-2 ring-surface">+{{ $users->count() - $max }}</span>
    @endif
</span>
