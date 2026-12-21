@props([
    'transaction',
    'showActions' => false,
])

@php
    use App\Support\NepaliDate\NepaliDate;

    $isIncome = $transaction->isIncome();
@endphp

<div class="ledger-row group">
    <span
        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control"
        style="background-color: {{ $transaction->category->colour() }}59; color: {{ $transaction->category->iconColour() }};"
    >
        <x-icon :name="$transaction->category->icon()" size="sm" />
    </span>

    <div class="min-w-0 flex-1">
        <p class="truncate text-sm font-medium text-ink-900">
            {{ $transaction->description ?: $transaction->category->label() }}
        </p>

        <p class="mt-0.5 flex flex-wrap items-center text-xs text-ink-500">
            <span class="font-nepali" lang="ne">{{ $transaction->nepali_date->toNepaliString() }}</span>
            <span class="meta-rule" aria-hidden="true"></span>
            <span>{{ $transaction->category->label() }}</span>

            @if ($transaction->remittance_sender)
                <span class="meta-rule" aria-hidden="true"></span>
                <span class="truncate">from {{ $transaction->remittance_sender }}</span>
            @endif

            @if ($transaction->payment_method)
                <span class="meta-rule" aria-hidden="true"></span>
                <span class="inline-flex items-center gap-1" style="color: {{ $transaction->payment_method->iconColour() }};">
                    <x-icon :name="$transaction->payment_method->icon()" size="xs" />
                    {{ $transaction->payment_method->label() }}
                </span>
            @endif
        </p>
    </div>

    <div class="shrink-0 text-right">
        <p class="tabular whitespace-nowrap text-sm font-semibold {{ $isIncome ? 'text-positive-600' : 'text-ink-900' }}">
            {{ $transaction->type->sign() }} Rs. {{ number_format((float) $transaction->amount) }}
        </p>
        <p class="font-nepali tabular mt-0.5 text-[11px] text-ink-400" lang="ne">
            रु. {{ NepaliDate::toNepaliAmount($transaction->amount) }}
        </p>

        @if ($transaction->remittance_source_currency)
            <p class="chip mt-1 bg-lavender-100 text-lavender-700">
                sent as {{ $transaction->remittance_source_currency }}
            </p>
        @endif
    </div>

    @if ($showActions)
        <div class="ml-1 flex shrink-0 items-center gap-0.5">
            <a
                href="{{ route('transactions.edit', $transaction) }}"
                class="rounded-control p-2 text-ink-400 transition-colors duration-150 hover:bg-cream-200 hover:text-ink-700"
                aria-label="Edit {{ $transaction->description ?: $transaction->category->label() }}"
            >
                <x-icon name="pencil" size="sm" />
            </a>

            <x-confirm-delete :transaction="$transaction" />
        </div>
    @endif
</div>
