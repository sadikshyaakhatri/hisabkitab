@props([
    'label',
    'amount',
    'icon',
    'tone' => 'cream',
    'caption' => null,
    'variant' => 'row',
    'badgeText' => null,
    'badgeTone' => 'neutral',
])

@php
    use App\Support\NepaliDate\NepaliDate;

    $tones = [
        'positive' => ['icon' => 'bg-sage-200/70 text-ink-700', 'figure' => 'text-positive-700'],
        'negative' => ['icon' => 'bg-blush-200/70 text-ink-700', 'figure' => 'text-ink-900'],
        'brand' => ['icon' => 'bg-butter-200/70 text-ink-700', 'figure' => 'text-ink-900'],
        'lavender' => ['icon' => 'bg-lavender-200/70 text-ink-700', 'figure' => 'text-ink-900'],
        'cream' => ['icon' => 'bg-cream-200 text-ink-600', 'figure' => 'text-ink-900'],
    ];

    $badgeTones = [
        'positive' => 'bg-sage-100 text-sage-700',
        'negative' => 'bg-blush-100 text-blush-700',
        'neutral' => 'bg-cream-200 text-ink-600',
    ];

    $tone = $tones[$tone] ?? $tones['cream'];
@endphp

@if ($variant === 'tile')
    {{-- A standalone card: label and icon up top, the figure is the whole point. --}}
    <div {{ $attributes->class(['sheet p-5']) }}>
        <div class="mb-3 flex items-start justify-between gap-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-ink-500">{{ $label }}</p>

            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control {{ $tone['icon'] }}">
                <x-icon :name="$icon" size="sm" />
            </span>
        </div>

        <p class="font-display tabular text-3xl font-bold tracking-tight {{ $tone['figure'] }}">
            Rs. {{ number_format($amount) }}
        </p>

        <div class="mt-3 flex flex-wrap items-center justify-between gap-x-2 gap-y-1">
            @if ($badgeText)
                <span class="chip {{ $badgeTones[$badgeTone] ?? $badgeTones['neutral'] }}">
                    {{ $badgeText }}
                </span>
            @endif

            <p class="font-nepali tabular ml-auto text-xs text-ink-400" lang="ne">
                रु. {{ NepaliDate::toNepaliAmount($amount) }}
            </p>
        </div>
    </div>
@else
    {{-- One ledger line among others in the same sheet — the icon tint carries
         the signal, so the row itself stays plain rather than becoming its own card. --}}
    <div {{ $attributes->class(['ledger-row items-center justify-between']) }}>
        <div class="flex min-w-0 items-center gap-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control {{ $tone['icon'] }}">
                <x-icon :name="$icon" size="sm" />
            </span>

            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-ink-600">{{ $label }}</p>

                @if ($caption)
                    <p class="truncate text-xs text-ink-400">{{ $caption }}</p>
                @endif
            </div>
        </div>

        <div class="shrink-0 text-right">
            <p class="tabular whitespace-nowrap text-lg font-semibold {{ $tone['figure'] }}">
                Rs. {{ number_format($amount) }}
            </p>

            <p class="font-nepali tabular text-xs text-ink-400" lang="ne">
                रु. {{ NepaliDate::toNepaliAmount($amount) }}
            </p>
        </div>
    </div>
@endif
