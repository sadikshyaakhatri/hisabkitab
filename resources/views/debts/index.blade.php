@php
    use App\Domain\Debts\Enums\DebtDirection;
    use App\Support\NepaliDate\NepaliDate;
@endphp

<x-app-layout title="Lend & borrow">
    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-900">
            Lend &amp; borrow
            <span class="font-nepali ml-1 text-lg font-medium text-ink-400" lang="ne">सापटी</span>
        </h1>
        <p class="mt-1 text-sm text-ink-500">
            Money between you and other people. Kept out of your income and expenses —
            a loan is neither.
        </p>
    </header>

    {{-- Standing --}}
    <div class="sheet mb-5 divide-y divide-cream-100 px-4">
        <x-stat-card
            label="You're owed"
            icon="arrow-up-right"
            tone="positive"
            :amount="$summary->owedToYou"
        />

        <x-stat-card
            label="You owe"
            icon="arrow-down-left"
            tone="negative"
            :amount="$summary->owedByYou"
        />

        <x-stat-card
            label="Net position"
            icon="arrow-left-right"
            tone="lavender"
            :amount="$summary->net()"
            :caption="$summary->net() >= 0 ? 'In your favour' : 'Against you'"
        />
    </div>

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Open --}}
        <x-card title="Still open" icon="handshake" class="lg:col-span-3">
            @if ($open->isNotEmpty())
                <div class="-mx-2 divide-y divide-cream-200">
                    @foreach ($open as $debt)
                        <x-debt-row :debt="$debt" />
                    @endforeach
                </div>
            @else
                <x-empty-state
                    icon="handshake"
                    title="Nothing outstanding"
                    message="Record money you've lent out or borrowed and it will show here."
                />
            @endif
        </x-card>

        {{-- Add --}}
        <x-card title="Record one" icon="plus" class="lg:col-span-2">
            <form method="POST" action="{{ route('debts.store') }}" class="space-y-4" x-data="{ direction: '{{ old('direction', 'lent') }}' }">
                @csrf

                <x-form.field label="Which way?" name="direction" required>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach ($directions as $option)
                            <label
                                class="flex cursor-pointer flex-col items-center gap-1 rounded-row border px-3 py-2.5 text-center text-sm font-semibold transition"
                                :class="direction === '{{ $option->value }}'
                                    ? 'border-blush-300 bg-blush-50 text-ink-800 ring-2 ring-blush-200'
                                    : 'border-cream-200 bg-white text-ink-600 hover:border-cream-300'"
                            >
                                <input type="radio" name="direction" value="{{ $option->value }}" x-model="direction" class="sr-only">
                                <x-icon :name="$option->icon()" size="sm" />
                                {{ $option->label() }}
                                <span class="text-[11px] font-normal text-ink-400">{{ $option->standing() }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-form.field>

                <x-form.field label="Person" name="person" required>
                    <x-form.input name="person" :value="old('person')" maxlength="80" placeholder="Sita" required />
                </x-form.field>

                <x-form.field label="Amount" name="amount" required>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-ink-400">
                            Rs.
                        </span>
                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="2000"
                            value="{{ old('amount') }}"
                            class="field-input tabular py-2.5 pl-11 text-lg font-semibold"
                        >
                    </div>
                </x-form.field>

                <x-form.field label="Date" name="nepali_date" required>
                    <x-form.nepali-date />
                </x-form.field>

                <x-form.field label="Note" name="description" hint="Optional — what it was for.">
                    <x-form.input name="description" :value="old('description')" maxlength="255" placeholder="Bus fare" />
                </x-form.field>

                <x-button variant="primary" size="md" class="w-full">Save</x-button>
            </form>
        </x-card>
    </div>

    {{-- Settled --}}
    @if ($settled->isNotEmpty())
        <x-card title="Settled" subtitle="Squared up — kept for the record" icon="circle-check" class="mt-5">
            <div class="-mx-2 divide-y divide-cream-200">
                @foreach ($settled as $debt)
                    <div class="flex flex-wrap items-center gap-3 px-2 py-2.5 opacity-70">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control bg-sage-200/70 text-ink-700">
                            <x-icon name="check" size="sm" />
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink-700">{{ $debt->person }}</p>
                            <p class="flex flex-wrap items-center text-xs text-ink-400">
                                <span>{{ $debt->direction->label() }}</span>
                                <span class="meta-rule" aria-hidden="true"></span>
                                <span class="font-nepali" lang="ne">{{ $debt->nepali_date->toNepaliString() }}</span>
                            </p>
                        </div>

                        <p class="tabular shrink-0 text-sm font-semibold text-ink-500">
                            Rs. {{ number_format((float) $debt->amount) }}
                        </p>

                        <form
                            method="POST"
                            action="{{ route('debts.destroy', $debt) }}"
                            onsubmit="return confirm('Remove the record for {{ addslashes($debt->person) }}?')"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-control p-2 text-ink-400 transition hover:bg-blush-100 hover:text-blush-500"
                                aria-label="Remove record for {{ $debt->person }}"
                            >
                                <x-icon name="trash-2" size="sm" />
                            </button>
                        </form>
                    </div>
                @endforeach
            </div>
        </x-card>
    @endif
</x-app-layout>
