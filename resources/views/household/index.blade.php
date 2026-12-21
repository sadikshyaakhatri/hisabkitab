<x-app-layout title="Household">
    <div class="mx-auto max-w-2xl">
        <header class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Household</h1>
            <p class="mt-1 text-sm text-ink-500">
                Share a budget and ledger with someone — a partner, a parent, anyone you keep money with.
            </p>
        </header>

        <x-card>
            @include('household.partials.form')
        </x-card>
    </div>
</x-app-layout>
