@props(['debt'])

@php
    use App\Domain\Debts\Enums\DebtDirection;
    use App\Support\NepaliDate\NepaliDate;

    $isLent = $debt->direction === DebtDirection::Lent;
@endphp

<div class="px-2 py-3">
    <div class="flex flex-wrap items-center gap-3">
        <span
            @class([
                'flex h-9 w-9 shrink-0 items-center justify-center rounded-control',
                'bg-sage-200/70 text-ink-700' => $isLent,
                'bg-peach-200/70 text-ink-700' => ! $isLent,
            ])
        >
            <x-icon :name="$debt->direction->icon()" size="sm" />
        </span>

        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-bold text-ink-800">{{ $debt->person }}</p>

            <p class="mt-0.5 flex flex-wrap items-center text-xs text-ink-500">
                <span>{{ $debt->direction->standing() }}</span>
                <span class="meta-rule" aria-hidden="true"></span>
                <span class="font-nepali" lang="ne">{{ $debt->nepali_date->toNepaliString() }}</span>

                @if ($debt->description)
                    <span class="meta-rule" aria-hidden="true"></span>
                    <span class="truncate">{{ $debt->description }}</span>
                @endif
            </p>
        </div>

        <div class="shrink-0 text-right">
            <p class="tabular whitespace-nowrap text-sm font-bold {{ $isLent ? 'text-sage-500' : 'text-ink-800' }}">
                Rs. {{ number_format($debt->outstanding()) }}
            </p>

            @if ($debt->isPartlyRepaid())
                <p class="tabular text-[11px] text-ink-400">
                    of Rs. {{ number_format((float) $debt->amount) }}
                </p>
            @endif
        </div>
    </div>

    @if ($debt->isPartlyRepaid())
        <div class="mt-2 pl-12">
            <div class="h-1.5 w-full overflow-hidden rounded-full bg-cream-200">
                <div
                    class="h-full rounded-full bg-sage-300"
                    style="width: {{ $debt->percentageRepaid() }}%;"
                ></div>
            </div>
            <p class="tabular mt-1 text-[11px] text-ink-400">
                Rs. {{ number_format($debt->repaid()) }} repaid so far
            </p>
        </div>
    @endif

    <div class="mt-2.5 flex flex-wrap items-end gap-2 pl-12">
        <form method="POST" action="{{ route('debts.repay', $debt) }}" class="flex items-end gap-2">
            @csrf
            <div class="w-28">
                <label class="field-label text-xs" for="repay-{{ $debt->id }}">
                    {{ $isLent ? 'Received' : 'Paid back' }}
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-2.5 flex items-center text-xs font-medium text-ink-400">
                        Rs.
                    </span>
                    <input
                        type="number"
                        id="repay-{{ $debt->id }}"
                        name="amount"
                        step="0.01"
                        min="0.01"
                        max="{{ $debt->outstanding() }}"
                        required
                        placeholder="{{ number_format($debt->outstanding(), 0, '.', '') }}"
                        class="field-input tabular py-1.5 pl-9"
                    >
                </div>
            </div>

            <x-button variant="secondary" size="sm" class="mb-0.5">Record</x-button>
        </form>

        <form method="POST" action="{{ route('debts.settle', $debt) }}" class="mb-0.5">
            @csrf
            <x-button variant="positive" size="sm">
                <x-icon name="check" size="sm" />
                Settle in full
            </x-button>
        </form>

        <form
            method="POST"
            action="{{ route('debts.destroy', $debt) }}"
            class="mb-0.5"
            onsubmit="return confirm('Remove the record for {{ addslashes($debt->person) }}?')"
        >
            @csrf
            @method('DELETE')
            <button
                type="submit"
                class="rounded-control p-2 text-ink-400 transition-colors duration-150 hover:bg-blush-100 hover:text-blush-500"
                aria-label="Remove record for {{ $debt->person }}"
            >
                <x-icon name="trash-2" size="sm" />
            </button>
        </form>
    </div>
</div>
