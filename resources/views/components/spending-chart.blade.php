@props([
    'slices',
    'total',
])

@php
    // Only the largest few categories get their own slice; whatever is left
    // is shown as one muted "others" band so the bar still reads as 100%.
    $shown = array_sum(array_map(static fn ($slice) => $slice->amount, $slices));
    $others = max(0, $total - $shown);
    $othersPercentage = $total > 0 ? round($others / $total * 100, 1) : 0;
@endphp

<div>
    <div class="flex h-3 w-full gap-0.5 overflow-hidden rounded-full bg-cream-200">
        @foreach ($slices as $slice)
            <div
                class="h-full transition-all duration-500"
                style="width: {{ $slice->percentage }}%; background-color: {{ $slice->category->colour() }};"
                title="{{ $slice->category->label() }} — {{ $slice->percentage }}%"
            ></div>
        @endforeach

        @if ($others > 0)
            <div
                class="h-full bg-ink-300 transition-all duration-500"
                style="width: {{ $othersPercentage }}%;"
                title="Other categories — {{ $othersPercentage }}%"
            ></div>
        @endif
    </div>

    <div class="tabular mt-1.5 flex justify-between text-[11px] text-ink-400">
        <span>0%</span>
        <span>50%</span>
        <span>100%</span>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-4">
        @foreach ($slices as $slice)
            <div class="rounded-row border border-cream-200 bg-white p-3">
                <p class="flex items-center gap-1.5 truncate text-xs font-medium text-ink-500">
                    <span
                        class="h-2 w-2 shrink-0 rounded-full"
                        style="background-color: {{ $slice->category->colour() }};"
                        aria-hidden="true"
                    ></span>
                    {{ $slice->category->label() }}
                </p>

                <p class="tabular mt-1.5 text-sm font-bold text-ink-900">
                    Rs. {{ number_format($slice->amount) }}
                </p>

                <p class="tabular text-xs text-ink-400">{{ $slice->percentage }}% of total</p>
            </div>
        @endforeach

        @if ($others > 0)
            <div class="rounded-row border border-cream-200 bg-white p-3">
                <p class="flex items-center gap-1.5 truncate text-xs font-medium text-ink-500">
                    <span class="h-2 w-2 shrink-0 rounded-full bg-ink-300" aria-hidden="true"></span>
                    Other
                </p>

                <p class="tabular mt-1.5 text-sm font-bold text-ink-900">
                    Rs. {{ number_format($others) }}
                </p>

                <p class="tabular text-xs text-ink-400">{{ $othersPercentage }}% of total</p>
            </div>
        @endif
    </div>
</div>
