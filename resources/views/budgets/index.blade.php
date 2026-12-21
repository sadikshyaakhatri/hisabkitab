@php
    use App\Support\NepaliDate\NepaliDate;

    $budgetedCategories = collect($categoryProgress)->keyBy(fn ($progress) => $progress->category->value);
@endphp

<x-app-layout title="Budget">
    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Budget</h1>
        <p class="mt-1 text-sm text-ink-500">
            Set a monthly limit and track spending against it.
        </p>
    </header>

    {{-- Month switcher --}}
    <x-card class="mb-5" padding="p-4">
        <form method="GET" action="{{ route('budgets.index') }}" class="flex flex-wrap items-end gap-3">
            <x-form.field label="Month" name="month" class="w-32">
                <x-form.select name="month" class="py-2">
                    @foreach (NepaliDate::MONTHS_NP as $number => $label)
                        <option value="{{ $number }}" @selected($month === $number)>{{ $label }}</option>
                    @endforeach
                </x-form.select>
            </x-form.field>

            <x-form.field label="Year" name="year" class="w-28">
                <x-form.select name="year" class="py-2">
                    @for ($option = $today->year + 1; $option >= $today->year - 6; $option--)
                        <option value="{{ $option }}" @selected($year === $option)>
                            {{ NepaliDate::toNepaliDigits($option) }}
                        </option>
                    @endfor
                </x-form.select>
            </x-form.field>

            <x-button variant="secondary" size="sm">Show</x-button>
        </form>
    </x-card>

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Overall budget --}}
        <x-card
            title="Monthly budget"
            :subtitle="$monthLabel"
            icon="target"
            class="lg:col-span-3"
        >
            @if ($overallProgress)
                <x-progress-bar :progress="$overallProgress" />
                <div class="my-5 border-t border-cream-200"></div>
            @else
                <p class="mb-5 text-sm text-ink-500">
                    No budget set for {{ $monthLabel }} yet.
                </p>
            @endif

            <form method="POST" action="{{ route('budgets.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">

                <x-form.field
                    :label="$overallBudget ? 'Update budget' : 'Set budget'"
                    name="amount"
                    class="min-w-[10rem] flex-1"
                >
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-ink-400">
                            Rs.
                        </span>

                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            inputmode="decimal"
                            step="0.01"
                            min="0"
                            required
                            placeholder="30000"
                            value="{{ old('amount', $overallBudget ? (float) $overallBudget->amount : '') }}"
                            class="field-input tabular py-2.5 pl-11 text-lg font-semibold"
                        >
                    </div>
                </x-form.field>

                <x-button variant="primary" size="md">
                    {{ $overallBudget ? 'Update' : 'Set budget' }}
                </x-button>
            </form>
        </x-card>

        {{-- Category budgets --}}
        <x-card
            title="Category budgets"
            subtitle="Optional, for the categories that creep up."
            icon="chart-pie"
            class="lg:col-span-2"
        >
            @if ($categoryProgress !== [])
                <div class="mb-5 space-y-4">
                    @foreach ($categoryProgress as $progress)
                        <x-progress-bar :progress="$progress" />
                    @endforeach
                </div>

                <div class="mb-5 border-t border-cream-200"></div>
            @endif

            <form method="POST" action="{{ route('budgets.store') }}" class="space-y-3">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="month" value="{{ $month }}">

                <x-form.field label="Category" name="category">
                    <x-form.select name="category" class="py-2" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}">
                                {{ $category->label() }}
                                @if ($budgetedCategories->has($category->value))
                                    · Rs. {{ number_format($budgetedCategories[$category->value]->limit) }}
                                @endif
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-form.field label="Amount" name="amount" hint="Set 0 to remove a category budget.">
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-ink-400">
                            Rs.
                        </span>

                        <input
                            type="number"
                            name="amount"
                            inputmode="decimal"
                            step="0.01"
                            min="0"
                            required
                            placeholder="8000"
                            class="field-input tabular py-2 pl-11 font-medium"
                        >
                    </div>
                </x-form.field>

                <x-button variant="primary" size="sm">Save category budget</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
