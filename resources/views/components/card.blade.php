@props([
    'title' => null,
    'subtitle' => null,
    'icon' => null,
    'padding' => 'p-5',
])

<section {{ $attributes->class(['sheet', $padding]) }}>
    @if ($title || isset($action))
        <header class="mb-4 flex items-start justify-between gap-3 border-b border-cream-200 pb-3">
            <div class="min-w-0">
                <h2 class="flex items-center gap-2 font-display text-sm font-semibold text-ink-900">
                    @if ($icon)
                        <x-icon :name="$icon" size="sm" class="text-ink-400" />
                    @endif
                    <span class="truncate">{{ $title }}</span>
                </h2>

                @if ($subtitle)
                    <p class="mt-0.5 text-xs text-ink-500">{{ $subtitle }}</p>
                @endif
            </div>

            @isset($action)
                <div class="shrink-0">{{ $action }}</div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
