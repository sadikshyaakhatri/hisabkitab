@props([
    'name',
    'size' => 'md',
])

@php
    use App\Support\Icons\IconPaths;

    $paths = IconPaths::get($name);

    // Literal strings so Tailwind's scanner can see them.
    $sizes = [
        'xs' => 'h-3.5 w-3.5',
        'sm' => 'h-4 w-4',
        'md' => 'h-5 w-5',
        'lg' => 'h-6 w-6',
        'xl' => 'h-8 w-8',
    ];
@endphp

@if ($paths)
    <svg
        {{ $attributes->class(['shrink-0', $sizes[$size] ?? $sizes['md']]) }}
        viewBox="0 0 24 24"
        fill="none"
        stroke="currentColor"
        stroke-width="1.75"
        stroke-linecap="round"
        stroke-linejoin="round"
        aria-hidden="true"
        focusable="false"
    >{!! $paths !!}</svg>
@endif
