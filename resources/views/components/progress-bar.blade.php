@props(['progress'])

@php
    use App\Support\NepaliDate\NepaliDate;
@endphp

<div>
    <div class="mb-2 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <p class="text-sm font-medium text-ink-700">{{ $progress->label() }}</p>

        <p class="tabular text-sm text-ink-600">
            <span class="font-semibold text-ink-900">Rs. {{ number_format($progress->spent) }}</span>
            <span class="text-ink-400">/ Rs. {{ number_format($progress->limit) }}</span>
        </p>
    </div>

    <div
        class="h-2 w-full overflow-hidden rounded-full bg-ink-200"
        role="progressbar"
        aria-valuenow="{{ (int) $progress->rawPercentage() }}"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="{{ $progress->label() }} progress"
    >
        <div
            class="animate-grow-x h-full origin-left rounded-full transition-all duration-500"
            style="width: {{ $progress->percentage() }}%; background-color: {{ $progress->barColour() }};"
        ></div>
    </div>

    <p class="tabular mt-2 text-sm">
        @if ($progress->isOverspent())
            <span class="font-semibold text-negative-600">
                Rs. {{ number_format(abs($progress->remaining())) }} over budget
            </span>
        @else
            <span class="font-semibold text-ink-700">
                Rs. {{ number_format($progress->remaining()) }} left
            </span>
        @endif

        <span class="font-nepali ml-1 text-ink-400" lang="ne">
            ({{ NepaliDate::toNepaliDigits((int) $progress->rawPercentage()) }}%)
        </span>
    </p>
</div>
