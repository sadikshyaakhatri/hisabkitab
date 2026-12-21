@props([
    'streak',
    'lastMonthWin' => null,
    'isFirstTime' => false,
])

@php
    use App\Support\NepaliDate\NepaliDate;
@endphp

{{-- Only genuine wins (or a first-time invite) reach here; the dashboard
     hides this block otherwise. --}}
<div class="flex flex-wrap gap-3">
    @if ($isFirstTime && ! $streak->isWorthShowing() && ! $lastMonthWin)
        <div class="flex flex-1 items-center gap-3 rounded-row border-l-4 border-l-lavender-400 bg-lavender-100 px-4 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-lavender-200/70 text-ink-700">
                <x-icon name="flame" size="sm" />
            </span>

            <div class="min-w-0">
                <p class="tabular text-sm font-bold text-ink-800">Start your streak</p>
                <p class="text-xs text-ink-500">
                    Log a transaction today — every run starts with day one.
                </p>
            </div>
        </div>
    @endif

    @if ($streak->isWorthShowing())
        <div @class([
            'flex flex-1 items-center gap-3 rounded-row border-l-4 px-4 py-3',
            'border-l-peach-400 bg-peach-100' => $streak->atRisk,
            'border-l-butter-400 bg-butter-100' => ! $streak->atRisk,
        ])>
            <span @class([
                'flex h-9 w-9 shrink-0 items-center justify-center rounded-control text-ink-700',
                'bg-peach-200/70' => $streak->atRisk,
                'bg-butter-200/70' => ! $streak->atRisk,
            ])>
                <x-icon name="flame" size="sm" />
            </span>

            <div class="min-w-0">
                <p class="tabular text-sm font-bold text-ink-800">
                    {{ $streak->days }} {{ Str::plural('day', $streak->days) }} in a row
                </p>
                <p @class(['text-xs', 'text-negative-700' => $streak->atRisk, 'text-ink-500' => ! $streak->atRisk])>
                    @if ($streak->atRisk)
                        You missed yesterday — log something today to save it.
                    @elseif ($streak->loggedToday)
                        Logged today — nice.
                    @else
                        Add one today to keep it going.
                    @endif
                </p>
            </div>
        </div>
    @endif

    @if ($lastMonthWin)
        <div class="flex flex-1 items-center gap-3 rounded-row border-l-4 border-l-sage-400 bg-sage-100 px-4 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control bg-sage-200/70 text-ink-700">
                <x-icon name="award" size="sm" />
            </span>

            <div class="min-w-0">
                <p class="tabular text-sm font-bold text-ink-800">
                    Rs. {{ number_format($lastMonthWin->saved()) }} under budget
                </p>
                <p class="text-xs text-ink-500">
                    You finished
                    <span class="font-nepali" lang="ne">{{ $lastMonthWin->month->toNepaliMonthYear() }}</span>
                    with room to spare.
                </p>
            </div>
        </div>
    @endif
</div>
