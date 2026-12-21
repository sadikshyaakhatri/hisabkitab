@props([
    'title' => null,
    'icon' => null,
])

{{-- Expects an Alpine scope providing `open`. --}}
<div
    x-show="open"
    x-cloak
    x-on:keydown.escape.window="open = false"
    class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center"
    role="dialog"
    aria-modal="true"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        x-on:click="open = false"
        class="absolute inset-0 bg-ink-800/25 backdrop-blur-sm"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-transition:enter="transition duration-300 ease-out"
        x-transition:enter-start="translate-y-6 scale-95 opacity-0"
        x-transition:enter-end="translate-y-0 scale-100 opacity-100"
        x-transition:leave="transition duration-200 ease-in"
        x-transition:leave-start="scale-100 opacity-100"
        x-transition:leave-end="scale-95 opacity-0"
        class="relative w-full max-w-sm rounded-section border border-white/80 bg-white p-6 shadow-float"
    >
        @if ($title)
            <h3 class="mb-2 flex items-center gap-2 text-base font-semibold text-ink-900">
                @if ($icon)
                    <x-icon :name="$icon" size="sm" class="text-ink-400" />
                @endif
                {{ $title }}
            </h3>
        @endif

        {{ $slot }}
    </div>
</div>
