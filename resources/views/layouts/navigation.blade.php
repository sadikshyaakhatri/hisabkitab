@php
    $links = [
        ['route' => 'dashboard', 'icon' => 'layout-dashboard', 'label' => 'Dashboard'],
        ['route' => 'income.create', 'icon' => 'arrow-down-left', 'label' => 'Add income'],
        ['route' => 'expenses.create', 'icon' => 'arrow-up-right', 'label' => 'Add expense'],
        ['route' => 'transactions.index', 'icon' => 'receipt-text', 'label' => 'Transactions'],
        ['route' => 'reports.index', 'icon' => 'chart-column', 'label' => 'Reports'],
        ['route' => 'debts.index', 'icon' => 'handshake', 'label' => 'Lend & borrow'],
        ['route' => 'goals.index', 'icon' => 'piggy-bank', 'label' => 'Saving up'],
        ['route' => 'recurring.index', 'icon' => 'repeat', 'label' => 'Recurring'],
        ['route' => 'budgets.index', 'icon' => 'target', 'label' => 'Budget'],
        // Household is being reworked — hidden from navigation for now.
        ['route' => 'profile.edit', 'icon' => 'settings', 'label' => 'Settings'],
    ];
@endphp

<nav class="flex h-full flex-col gap-0.5" aria-label="Main">
    @foreach ($links as $link)
        <x-nav-item
            :href="route($link['route'])"
            :icon="$link['icon']"
            :active="request()->routeIs($link['route'])"
        >
            {{ $link['label'] }}
        </x-nav-item>
    @endforeach

    <div class="mt-auto border-t border-cream-200 pt-3">
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="flex w-full items-center gap-3 rounded-row px-3 py-2 text-sm font-medium text-ink-500 transition hover:bg-cream-50 hover:text-ink-800"
            >
                <x-icon name="log-out" size="sm" />
                <span>Log out</span>
            </button>
        </form>
    </div>
</nav>
