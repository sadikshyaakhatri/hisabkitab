@php
    use App\Domain\Transactions\Enums\TransactionType;

    $isIncome = $type === TransactionType::Income;
@endphp

<x-app-layout :title="$isIncome ? 'Add income' : 'Add expense'">
    <div class="mx-auto max-w-2xl">
        <header class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">
                {{ $isIncome ? 'Add income' : 'Add expense' }}
            </h1>

            <p class="mt-1 text-sm text-ink-500">
                {{ $isIncome ? 'Record money coming in.' : 'Record money going out.' }}
            </p>
        </header>

        <x-card>
            <x-transaction-form
                :type="$type"
                :categories="$categories"
                :action="$isIncome ? route('income.store') : route('expenses.store')"
                :submit-label="$isIncome ? 'Save income' : 'Save expense'"
            />
        </x-card>
    </div>
</x-app-layout>
