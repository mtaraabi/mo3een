@props(['users', 'max' => 3, 'size' => 'sm'])

<span {{ $attributes->class(['flex items-center -space-x-1.5 space-x-reverse']) }}>
    @foreach ($users->take($max) as $user)
        <x-avatar :user="$user" :size="$size" wire:key="avatar-{{ $user->id }}" />
    @endforeach
    @if ($users->count() > $max)
        <span class="inline-flex size-6 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-800 text-[10px] text-slate-600 dark:text-slate-400 ring-2 ring-white dark:ring-slate-900">+{{ $users->count() - $max }}</span>
    @endif
</span>
