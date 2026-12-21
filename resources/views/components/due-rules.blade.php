@props(['due'])

{{--
    Recurring items whose day has come round. Nothing is written until the
    user confirms, so the ledger only ever holds what actually happened.
--}}
<div class="space-y-2">
    @foreach ($due as $item)
        @php
            $rule = $item->rule;
            $isIncome = $rule->type === App\Domain\Transactions\Enums\TransactionType::Income;
        @endphp

        <div class="flex flex-wrap items-center gap-3 rounded-row border border-lavender-200 bg-white/70 px-3 py-2.5">
            <span
                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control"
                style="background-color: {{ $rule->category->colour() }}59; color: {{ $rule->category->iconColour() }};"
            >
                <x-icon :name="$rule->category->icon()" size="sm" />
            </span>

            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-ink-800">{{ $rule->label() }}</p>

                <p class="mt-0.5 flex flex-wrap items-center text-xs text-ink-500">
                    <span class="font-nepali" lang="ne">{{ $item->date->toNepaliString() }}</span>
                    <span class="meta-rule" aria-hidden="true"></span>

                    @if ($item->isOverdue())
                        <span class="text-negative-700">
                            {{ $item->daysOverdue }} {{ Str::plural('day', $item->daysOverdue) }} ago
                        </span>
                    @else
                        <span>due today</span>
                    @endif
                </p>
            </div>

            <p class="tabular shrink-0 text-sm font-bold {{ $isIncome ? 'text-sage-500' : 'text-ink-800' }}">
                {{ $rule->type->sign() }} Rs. {{ number_format((float) $rule->amount) }}
            </p>

            <div class="flex shrink-0 items-center gap-2">
                <form method="POST" action="{{ route('recurring.confirm', $rule) }}">
                    @csrf
                    <x-button variant="positive" size="sm">
                        <x-icon name="check" size="sm" />
                        Confirm
                    </x-button>
                </form>

                <form method="POST" action="{{ route('recurring.skip', $rule) }}">
                    @csrf
                    <x-button variant="ghost" size="sm">Skip</x-button>
                </form>
            </div>
        </div>
    @endforeach
</div>
