@php
    $user = auth()->user();
    $hour = (int) now()->timezone('Asia/Kathmandu')->format('G');

    $greeting = match (true) {
        $hour < 12 => 'Good morning',
        $hour < 17 => 'Good afternoon',
        default => 'Good evening',
    };
@endphp

<x-app-layout title="Dashboard">
    {{-- Greeting --}}

    {{-- Earned wins: a run of days logged, a month finished under budget. --}}
    @if ($summary->hasEncouragement() || $summary->isFirstTimeUser())
        <div class="mb-6">
            <x-encouragement
                :streak="$summary->streak"
                :last-month-win="$summary->lastMonthWin"
                :is-first-time="$summary->isFirstTimeUser()"
            />
        </div>
    @endif
    
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-2xl font-semibold tracking-tight text-ink-900">
                    {{ $greeting }}, {{ $user->firstName() }}
                </h1>

                <span class="chip bg-butter-100 text-butter-700">
                    <x-icon name="map-pin" size="xs" />
                    Kathmandu
                </span>
            </div>

            <p class="mt-1 flex flex-wrap items-center gap-x-1.5 text-sm">
                <span class="font-nepali font-medium text-ink-700" lang="ne">
                    {{ $summary->today->toNepaliString() }}
                </span>
                <span class="meta-rule" aria-hidden="true"></span>
                <span class="text-ink-400">{{ $summary->today->toAd()->format('F j, Y') }}</span>
            </p>
        </div>

        <div class="hidden gap-2 sm:flex">
            <x-button :href="route('income.create')" variant="secondary" size="sm" class="!rounded-full">
                <x-icon name="arrow-down-left" size="sm" />
                Income
            </x-button>

            <x-button :href="route('expenses.create')" variant="primary" size="sm" class="!rounded-full">
                <x-icon name="plus" size="sm" />
                Add expense
            </x-button>
        </div>
    </header>

    {{-- Summary tiles --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <x-stat-card
            variant="tile"
            label="This month's income"
            icon="trending-up"
            tone="positive"
            :amount="$summary->totalIncome"
            :badge-text="$summary->incomeChange ? ($summary->incomeChange->isIncrease() ? '+' : '-') . $summary->incomeChange->rounded() . '% vs last month' : null"
            :badge-tone="$summary->incomeChange?->isIncrease() ? 'positive' : 'negative'"
        />

        <x-stat-card
            variant="tile"
            label="This month's expenses"
            icon="trending-down"
            tone="negative"
            :amount="$summary->totalExpenses"
            :badge-text="$summary->expenseChange ? ($summary->expenseChange->isIncrease() ? '+' : '-') . $summary->expenseChange->rounded() . '% vs last month' : null"
            :badge-tone="$summary->expenseChange?->isIncrease() ? 'negative' : 'positive'"
        />

        <x-stat-card
            variant="tile"
            label="This month's balance"
            icon="scale"
            tone="lavender"
            :amount="$summary->balance()"
            :badge-text="$summary->hasHealthyBalance() ? 'Healthy balance' : 'Negative balance'"
            :badge-tone="$summary->hasHealthyBalance() ? 'positive' : 'negative'"
        />
    </div>
    
    {{-- Quick add, and today's safe-to-spend figure --}}
    <div class="mb-6 grid gap-5 lg:grid-cols-5">
        <section class="sheet lg:col-span-3" aria-labelledby="quick-add-heading">
            <div class="p-5 pb-0">
                <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
                    <h2 id="quick-add-heading" class="text-xs font-semibold uppercase tracking-wide text-ink-500">
                        Quick add
                    </h2>

                    <div class="flex items-baseline gap-3">
                        <p class="text-xs text-ink-400">One tap records it instantly for today</p>

                        @if ($summary->hasQuickAdds())
                            <a
                                href="{{ route('quick-add.index') }}"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 transition hover:text-brand-800"
                            >
                                Manage
                                <x-icon name="chevron-right" size="xs" />
                            </a>
                        @endif
                    </div>
                </div>
            </div>

            <div class="p-5 pt-0">
                @if ($summary->hasQuickAdds())
                    <x-quick-add :suggestions="$summary->quickAdds" />
                @else
                    <x-empty-state
                        icon="zap"
                        title="No shortcuts yet"
                        message="Record a few expenses and your most frequent ones will show up here."
                    />
                @endif
            </div>
        </section>

        <div class="lg:col-span-2">
            @if ($summary->safeToSpend)
                <x-safe-to-spend :safe-to-spend="$summary->safeToSpend" :today="$summary->today" />
            @else
                <div class="sheet flex h-full flex-col justify-center p-5 text-center">
                    <x-icon name="target" size="lg" class="mx-auto mb-2 text-ink-300" />
                    <p class="text-sm font-semibold text-ink-800">No budget set</p>
                    <p class="mt-1 text-xs text-ink-500">Set a monthly limit to see what's safe to spend today.</p>
                    <x-button :href="route('budgets.index')" variant="primary" size="sm" class="mx-auto mt-3">
                        Set a budget
                    </x-button>
                </div>
            @endif
        </div>
    </div>

    {{-- Where it went --}}
    <x-card
        title="Where it went"
        subtitle="Category breakdown of all expenses logged this month"
        icon="chart-pie"
        class="mb-6"
    >
        <x-slot:action>
            <div class="text-right">
                <p class="text-xs font-semibold uppercase tracking-wide text-ink-400">Total this month</p>
                <p class="tabular text-lg font-bold text-ink-900">
                    Rs. {{ number_format($summary->thisMonthSpending) }}
                    <span class="font-nepali text-sm font-normal text-ink-400" lang="ne">
                        (रु. {{ \App\Support\NepaliDate\NepaliDate::toNepaliAmount($summary->thisMonthSpending) }})
                    </span>
                </p>
            </div>
        </x-slot:action>

        @if ($summary->hasSpendingBreakdown())
            <x-spending-chart :slices="$summary->spendingBreakdown" :total="$summary->thisMonthSpending" />
        @else
            <x-empty-state
                icon="chart-pie"
                title="No spending this month"
                message="Record an expense and the breakdown will appear here."
            >
                <x-slot:action>
                    <x-button :href="route('expenses.create')" variant="primary" size="sm">
                        Add an expense
                    </x-button>
                </x-slot:action>
            </x-empty-state>
        @endif
    </x-card>

    {{-- Lend & borrow, saving up, and recurring items due --}}
    @if ($summary->debts->hasAny() || $summary->hasGoals() || $summary->hasDueRules())
        <div class="mt-5 grid gap-5 lg:grid-cols-3">
            @if ($summary->debts->hasAny())
                <x-card title="Lend & borrow" icon="handshake">
                    <x-slot:action>
                        <a
                            href="{{ route('debts.index') }}"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 transition hover:text-brand-800"
                        >
                            Manage
                            <x-icon name="chevron-right" size="xs" />
                        </a>
                    </x-slot:action>

                    <div class="grid grid-cols-2 gap-2.5">
                        <div class="rounded-row bg-sage-100 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-sage-700">You're owed</p>
                            <p class="tabular mt-1 text-lg font-bold text-sage-700">
                                Rs. {{ number_format($summary->debts->owedToYou) }}
                            </p>
                        </div>

                        <div class="rounded-row bg-butter-100 p-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-butter-700">You owe</p>
                            <p class="tabular mt-1 text-lg font-bold text-butter-700">
                                Rs. {{ number_format($summary->debts->owedByYou) }}
                            </p>
                        </div>
                    </div>

                    <p class="mt-3 text-xs italic text-ink-400">
                        Kept out of your regular income and expenses.
                    </p>
                </x-card>
            @endif

            @if ($summary->hasGoals())
                <x-card title="Saving up" icon="piggy-bank">
                    <x-slot:action>
                        <a
                            href="{{ route('goals.index') }}"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 transition hover:text-brand-800"
                        >
                            Manage
                            <x-icon name="chevron-right" size="xs" />
                        </a>
                    </x-slot:action>

                    <div class="space-y-3">
                        @foreach ($summary->goals as $goalProgress)
                            <x-goal-card :progress="$goalProgress" compact />
                        @endforeach
                    </div>
                </x-card>
            @endif

            {{-- Recurring items waiting on a confirmation. --}}
            @if ($summary->hasDueRules())
                <x-card title="Due this month" icon="repeat">
                    <x-slot:action>
                        <a
                            href="{{ route('recurring.index') }}"
                            class="inline-flex items-center gap-1 text-xs font-semibold text-brand-700 transition hover:text-brand-800"
                        >
                            Manage
                            <x-icon name="chevron-right" size="xs" />
                        </a>
                    </x-slot:action>

                    <x-due-rules :due="$summary->dueRules" />

                    <p class="mt-3 text-xs italic text-ink-400">
                        Confirm to add them to your ledger.
                    </p>
                </x-card>
            @endif
        </div>
    @endif

    {{-- Recent transactions, and the monthly budget --}}
    <div class="mt-5 grid gap-5 lg:grid-cols-5">
        <x-card title="Recent transactions" icon="receipt-text" class="lg:col-span-3">
            <x-slot:action>
                <a
                    href="{{ route('transactions.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 transition hover:text-brand-800"
                >
                    View all
                    <x-icon name="chevron-right" size="xs" />
                </a>
            </x-slot:action>

            @if ($summary->hasTransactions())
                <div class="-mx-2 divide-y divide-cream-200">
                    @foreach ($summary->recentTransactions as $transaction)
                        <x-transaction-row :transaction="$transaction" />
                    @endforeach
                </div>
            @else
                <x-empty-state
                    icon="inbox"
                    title="No transactions yet"
                    message="Add your first income or expense to get started."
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

        <x-card title="Monthly budget" icon="target" class="lg:col-span-2">
            <x-slot:action>
                <a
                    href="{{ route('budgets.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-brand-700 transition hover:text-brand-800"
                >
                    Manage
                    <x-icon name="chevron-right" size="xs" />
                </a>
            </x-slot:action>

            @if ($summary->budgetProgress)
                <x-progress-bar :progress="$summary->budgetProgress" />
            @else
                <x-empty-state
                    icon="target"
                    title="No budget set"
                    message="Set a monthly limit to track spending against it."
                >
                    <x-slot:action>
                        <x-button :href="route('budgets.index')" variant="primary" size="sm">
                            Set a budget
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            @endif
        </x-card>
    </div>

    {{-- Footer --}}
    <footer class="mt-8 flex flex-wrap items-center justify-between gap-3 border-t border-cream-200 pt-4 text-xs text-ink-400">
        <p class="flex items-center">
            Personal Finance Ledger
            <span class="meta-rule" aria-hidden="true"></span>
            Kathmandu, Nepal
        </p>

        <div class="flex flex-wrap items-center gap-4">
            <a href="{{ route('profile.edit') }}" class="font-medium text-ink-500 transition-colors duration-150 hover:text-ink-800">
                Ledger settings
            </a>

            <a
                href="{{ route('transactions.export') }}"
                class="inline-flex items-center gap-1 font-medium text-ink-500 transition-colors duration-150 hover:text-ink-800"
            >
                <x-icon name="download" size="xs" />
                Export CSV
            </a>

            <span class="font-nepali" lang="ne">नेपाली पात्रो {{ \App\Support\NepaliDate\NepaliDate::toNepaliDigits($summary->today->year) }}</span>
        </div>
    </footer>
</x-app-layout>
