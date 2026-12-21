@props(['safeToSpend', 'today'])

@php
    use App\Support\NepaliDate\NepaliDate;

    $overspent = $safeToSpend->isOverspent();
    $tight = $safeToSpend->isTight();

    // A light tint carries the status instead of a dark card — the dot and
    // the border still flag overspent/tight/on-track at a glance.
    $tone = match (true) {
        $overspent => ['bg' => 'bg-peach-100', 'border' => 'border-l-peach-400', 'dot' => 'bg-peach-500'],
        $tight => ['bg' => 'bg-butter-100', 'border' => 'border-l-butter-400', 'dot' => 'bg-butter-500'],
        default => ['bg' => 'bg-sage-100', 'border' => 'border-l-sage-400', 'dot' => 'bg-sage-500'],
    };
@endphp

<div class="sheet animate-rise border-l-4 {{ $tone['bg'] }} {{ $tone['border'] }} p-5">
    <div class="flex items-center justify-between gap-2">
        <p class="flex items-center gap-2 text-xs font-semibold uppercase tracking-wide text-ink-500">
            <span class="h-2 w-2 rounded-full {{ $tone['dot'] }}"></span>
            Safe to spend today
        </p>

        <p class="text-xs font-semibold uppercase tracking-wide text-ink-400">
            {{ $safeToSpend->daysRemaining }} {{ Str::plural('day', $safeToSpend->daysRemaining) }} left
        </p>
    </div>

    @if ($overspent)
        <p class="tabular font-display mt-3 text-4xl font-bold tracking-tight text-ink-900">
            Rs. 0
        </p>
        <p class="mt-1 text-sm font-medium text-negative-700">
            Rs. {{ number_format(abs($safeToSpend->budgetRemaining)) }} over budget this month.
        </p>
    @else
        <p class="tabular font-display mt-3 flex items-baseline gap-1.5 text-4xl font-bold tracking-tight text-ink-900">
            Rs. {{ number_format($safeToSpend->perDay()) }}
            <span class="text-base font-medium text-ink-400">/ day</span>
        </p>
        <p class="font-nepali tabular mt-0.5 text-sm text-ink-500" lang="ne">
            रु. {{ NepaliDate::toNepaliAmount($safeToSpend->perDay()) }}
        </p>
    @endif

    <div class="mt-4 flex items-center justify-between gap-2 border-t border-white/70 pt-3 text-sm">
        <p class="text-ink-500">Remaining budget</p>
        <p class="tabular font-semibold text-ink-800">
            Rs. {{ number_format(max(0, $safeToSpend->budgetRemaining)) }} left in
            <span class="font-nepali" lang="ne">{{ $today->toNepaliMonthYear() }}</span>
        </p>
    </div>
</div>
