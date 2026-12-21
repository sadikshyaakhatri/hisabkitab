@props([
    'progress',
    'compact' => false,
])

@php
    use App\Support\NepaliDate\NepaliDate;

    $goal = $progress->goal;
@endphp

<div @class([
    'rounded-row border-l-4 bg-cream-50 p-4',
    'border-l-sage-400' => $goal->isReached(),
    'border-l-peach-400' => $progress->isMissed(),
    'border-l-butter-400' => ! $goal->isReached() && ! $progress->isMissed(),
])>
    <div class="mb-2 flex flex-wrap items-start justify-between gap-2">
        <div class="min-w-0">
            <p class="flex items-center gap-1.5 text-sm font-bold text-ink-800">
                @if ($goal->isReached())
                    <x-icon name="trophy" size="sm" class="text-sage-500" />
                @else
                    <x-icon name="calendar-heart" size="sm" class="text-ink-400" />
                @endif
                {{ $goal->name }}
            </p>

            <p class="mt-0.5 flex flex-wrap items-center text-xs text-ink-500">
                <span class="font-nepali" lang="ne">{{ $goal->target_nepali_date->toNepaliString() }}</span>
                <span class="meta-rule" aria-hidden="true"></span>
                <span @class(['font-semibold text-sage-500' => $goal->isReached(), 'text-negative-700' => $progress->isMissed()])>
                    {{ $progress->countdown() }}
                </span>
            </p>
        </div>

        <p class="tabular shrink-0 text-right text-sm">
            <span class="font-bold text-ink-800">Rs. {{ number_format($goal->savedAmount()) }}</span>
            <span class="text-ink-400">/ {{ number_format((float) $goal->target_amount) }}</span>
        </p>
    </div>

    <div
        class="h-2 w-full overflow-hidden rounded-full bg-white/70"
        role="progressbar"
        aria-valuenow="{{ (int) $goal->percentage() }}"
        aria-valuemin="0"
        aria-valuemax="100"
        aria-label="{{ $goal->name }} progress"
    >
        <div
            class="animate-grow-x h-full origin-left rounded-full"
            style="width: {{ $goal->percentage() }}%; background-color: {{ $progress->barColour() }};"
        ></div>
    </div>

    <p class="tabular mt-2 text-xs text-ink-600">
        @if ($goal->isReached())
            <span class="font-semibold text-sage-500">Fully saved for.</span>
        @else
            <span class="font-semibold">Rs. {{ number_format($progress->perMonth()) }}</span>
            a month for {{ $progress->monthsLeft }} {{ Str::plural('month', $progress->monthsLeft) }}
            <span class="meta-rule inline-block" aria-hidden="true"></span>
            <span class="text-ink-400">Rs. {{ number_format($goal->remaining()) }} to go</span>
        @endif
    </p>

    @unless ($compact)
        <div class="mt-3 flex flex-wrap items-end gap-2 border-t border-white/70 pt-3">
            <form method="POST" action="{{ route('goals.contribute', $goal) }}" class="flex items-end gap-2">
                @csrf
                <div class="w-32">
                    <label class="field-label text-xs" for="contribute-{{ $goal->id }}">Set aside</label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-medium text-ink-400">
                            Rs.
                        </span>
                        <input
                            type="number"
                            id="contribute-{{ $goal->id }}"
                            name="amount"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="{{ number_format($progress->perMonth(), 0, '.', '') }}"
                            class="field-input tabular py-1.5 pl-9"
                        >
                    </div>
                </div>

                <x-button variant="primary" size="sm" class="mb-0.5">Add</x-button>
            </form>

            <form
                method="POST"
                action="{{ route('goals.destroy', $goal) }}"
                class="mb-0.5"
                onsubmit="return confirm('Remove the {{ addslashes($goal->name) }} goal?')"
            >
                @csrf
                @method('DELETE')
                <button
                    type="submit"
                    class="rounded-control p-2 text-ink-400 transition-colors duration-150 hover:bg-blush-100 hover:text-blush-500"
                    aria-label="Remove {{ $goal->name }} goal"
                >
                    <x-icon name="trash-2" size="sm" />
                </button>
            </form>
        </div>
    @endunless
</div>
