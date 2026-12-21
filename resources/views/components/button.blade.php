@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'type' => 'submit',
])

@php
    // Pastel fills carry dark ink text — the tint is the colour signal, the
    // text stays readable.
    $variants = [
        'primary' => 'bg-blush-300 text-ink-800 hover:bg-blush-400 focus-visible:ring-blush-200',
        'positive' => 'bg-sage-300 text-ink-800 hover:bg-sage-400 focus-visible:ring-sage-200',
        'butter' => 'bg-butter-300 text-ink-800 hover:bg-butter-400 focus-visible:ring-butter-200',
        'lavender' => 'bg-lavender-200 text-ink-800 hover:bg-lavender-300 focus-visible:ring-lavender-200',
        'secondary' => 'bg-white text-ink-700 ring-1 ring-cream-300 hover:bg-cream-50 focus-visible:ring-blush-200',
        'ghost' => 'text-ink-500 hover:bg-white/70 hover:text-ink-700 focus-visible:ring-cream-300',
        'danger' => 'bg-peach-300 text-ink-800 hover:bg-peach-400 focus-visible:ring-peach-200',
    ];

    $sizes = [
        'sm' => 'px-3.5 py-2 text-sm gap-1.5',
        'md' => 'px-5 py-2.5 text-sm gap-2',
        'lg' => 'px-6 py-3 text-base gap-2',
    ];

    $classes = implode(' ', [
        'inline-flex items-center justify-center rounded-control font-semibold',
        $variant === 'ghost' ? '' : 'shadow-raised',
        'transition-colors duration-150 active:scale-[0.97]',
        'focus:outline-none focus-visible:ring-4',
        'disabled:cursor-not-allowed disabled:opacity-60',
        $variants[$variant] ?? $variants['primary'],
        $sizes[$size] ?? $sizes['md'],
    ]);
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->class($classes) }}>{{ $slot }}</a>
@else
    <button type="{{ $type }}" {{ $attributes->class($classes) }}>{{ $slot }}</button>
@endif
