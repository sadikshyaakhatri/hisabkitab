@php
    use App\Domain\Transactions\Enums\TransactionType;

    $isIncome = $type === TransactionType::Income;
@endphp

<x-app-layout title="Edit transaction">
    <div class="mx-auto max-w-2xl">
        <header class="mb-6">
            <a
                href="{{ route('transactions.index') }}"
                class="mb-2 inline-flex items-center gap-1.5 text-sm font-medium text-ink-500 transition hover:text-ink-800"
            >
                <x-icon name="arrow-right" size="sm" class="rotate-180" />
                Back to transactions
            </a>

            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">
                Edit {{ $isIncome ? 'income' : 'expense' }}
            </h1>
        </header>

        <x-card>
            <x-transaction-form
                :type="$type"
                :categories="$categories"
                :transaction="$transaction"
                :action="route('transactions.update', $transaction)"
                method="PUT"
                submit-label="Save changes"
            />
        </x-card>
    </div>
</x-app-layout>
