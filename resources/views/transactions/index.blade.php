@php
    use App\Domain\Transactions\Enums\TransactionCategory;
    use App\Domain\Transactions\Enums\TransactionType;
    use App\Support\NepaliDate\NepaliDate;

    $monthTotals = $transactions->getCollection()
        ->groupBy(fn ($transaction) => $transaction->type->value)
        ->map(fn ($group) => $group->sum(fn ($transaction) => (float) $transaction->amount));
@endphp

<x-app-layout title="Transactions">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Transactions</h1>
            <p class="mt-1 text-sm text-ink-500">
                Everything you've recorded, newest first.
            </p>
        </div>

        <div class="flex gap-2">
            <x-button :href="route('income.create')" variant="secondary" size="sm">
                <x-icon name="arrow-down-left" size="sm" />
                Income
            </x-button>

            <x-button :href="route('expenses.create')" variant="primary" size="sm">
                <x-icon name="plus" size="sm" />
                Expense
            </x-button>
        </div>
    </header>

    {{-- Filters --}}
    <x-card class="mb-5" padding="p-4">
        <form method="GET" action="{{ route('transactions.index') }}" class="space-y-3">
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                <x-form.field label="Type" name="type">
                    <x-form.select name="type" class="py-2">
                        <option value="">All</option>
                        @foreach (TransactionType::cases() as $option)
                            <option value="{{ $option->value }}" @selected($filters->type === $option)>
                                {{ $option->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-form.field label="Category" name="category">
                    <x-form.select name="category" class="py-2">
                        <option value="">All</option>

                        <optgroup label="Income">
                            @foreach (TransactionCategory::forType(TransactionType::Income) as $option)
                                <option value="{{ $option->value }}" @selected($filters->category === $option)>
                                    {{ $option->label() }}
                                </option>
                            @endforeach
                        </optgroup>

                        <optgroup label="Expense">
                            @foreach (TransactionCategory::forType(TransactionType::Expense) as $option)
                                <option value="{{ $option->value }}" @selected($filters->category === $option)>
                                    {{ $option->label() }}
                                </option>
                            @endforeach
                        </optgroup>
                    </x-form.select>
                </x-form.field>

                <x-form.field label="Nepali month" name="month">
                    <div class="grid grid-cols-2 gap-2">
                        <x-form.select name="month" class="py-2">
                            <option value="">Any</option>
                            @foreach (NepaliDate::MONTHS_NP as $number => $label)
                                <option value="{{ $number }}" @selected($filters->month === $number)>{{ $label }}</option>
                            @endforeach
                        </x-form.select>

                        <x-form.select name="year" class="py-2">
                            <option value="">Any</option>
                            @for ($year = $today->year + 1; $year >= $today->year - 6; $year--)
                                <option value="{{ $year }}" @selected($filters->year === $year)>
                                    {{ NepaliDate::toNepaliDigits($year) }}
                                </option>
                            @endfor
                        </x-form.select>
                    </div>
                </x-form.field>

                <x-form.field label="Search note" name="search">
                    <x-form.input
                        name="search"
                        :value="$filters->search"
                        class="py-2"
                        placeholder="rent, lunch…"
                    />
                </x-form.field>

                <x-form.field label="Paid with" name="payment_method">
                    <x-form.select name="payment_method" class="py-2">
                        <option value="">Any</option>
                        @foreach (App\Domain\Transactions\Enums\PaymentMethod::all() as $option)
                            <option value="{{ $option->value }}" @selected($filters->paymentMethod === $option)>
                                {{ $option->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                {{-- Shrawan to Asar, not the BS calendar year. --}}
                <x-form.field label="Fiscal year" name="fiscal_year" hint="साउन–असार">
                    <x-form.select name="fiscal_year" class="py-2">
                        <option value="">Any</option>
                        @foreach (App\Support\NepaliDate\NepaliFiscalYear::recent() as $option)
                            <option value="{{ $option->startYear }}" @selected($filters->fiscalYear?->startYear === $option->startYear)>
                                {{ $option->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>
            </div>

            <div class="flex flex-wrap items-center gap-2 border-t border-cream-200 pt-3">
                <x-button variant="primary" size="sm">
                    <x-icon name="search" size="sm" />
                    Apply filters
                </x-button>

                @if ($filters->hasAny())
                    <x-button :href="route('transactions.index')" variant="ghost" size="sm" type="button">
                        Clear
                    </x-button>
                @endif
            </div>
        </form>
    </x-card>

    {{-- Results --}}
    <x-card>
        @if ($transactions->total() > 0)
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b border-cream-200 pb-3 text-sm">
                <p class="text-ink-500">
                    <span class="tabular font-semibold text-ink-900">{{ $transactions->total() }}</span>
                    {{ Str::plural('entry', $transactions->total()) }}
                    @if ($filters->hasAny())
                        <span class="text-ink-400">· filtered</span>
                    @endif
                </p>

                <div class="tabular flex gap-3 text-xs font-medium">
                    @if (($monthTotals['income'] ?? 0) > 0)
                        <span class="text-positive-600">+ Rs. {{ number_format($monthTotals['income']) }}</span>
                    @endif

                    @if (($monthTotals['expense'] ?? 0) > 0)
                        <span class="text-ink-700">- Rs. {{ number_format($monthTotals['expense']) }}</span>
                    @endif

                    <span class="text-ink-400">on this page</span>
                </div>
            </div>

            <div class="-mx-2 divide-y divide-cream-200">
                @foreach ($transactions as $transaction)
                    <x-transaction-row :transaction="$transaction" show-actions />
                @endforeach
            </div>

            @if ($transactions->hasPages())
                <div class="mt-5 border-t border-cream-200 pt-4">
                    {{ $transactions->links() }}
                </div>
            @endif
        @elseif ($filters->hasAny())
            <x-empty-state
                icon="search"
                title="Nothing matches those filters"
                message="Try widening the search — a different month or category."
            >
                <x-slot:action>
                    <x-button :href="route('transactions.index')" variant="secondary" size="sm">
                        Clear filters
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        @else
            <x-empty-state
                icon="inbox"
                title="No transactions yet"
                message="Record your first income or expense to get started."
            >
                <x-slot:action>
                    <div class="flex flex-wrap justify-center gap-2">
                        <x-button :href="route('income.create')" variant="secondary" size="sm">Add income</x-button>
                        <x-button :href="route('expenses.create')" variant="primary" size="sm">Add expense</x-button>
                    </div>
                </x-slot:action>
            </x-empty-state>
        @endif
    </x-card>
</x-app-layout>
