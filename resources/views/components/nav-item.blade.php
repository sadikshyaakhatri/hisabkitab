@props([
    'href',
    'icon',
    'active' => false,
])

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->class([
        'flex items-center gap-3 rounded-row px-3.5 py-2.5 text-sm font-semibold transition-colors duration-150',
        'bg-blush-100 text-ink-800' => $active,
        'text-ink-500 hover:bg-white/70 hover:text-ink-700' => ! $active,
    ]) }}
>
    <x-icon :name="$icon" size="sm" @class(['text-blush-500' => $active, 'text-ink-400' => ! $active]) />
    <span>{{ $slot }}</span>
</a>
