@props([
    'type',
    'categories',
    'transaction' => null,
    'action',
    'method' => 'POST',
    'submitLabel' => 'Save',
])

@php
    use App\Domain\Transactions\Enums\TransactionType;

    $isIncome = $type === TransactionType::Income;
@endphp

<form
    method="POST"
    action="{{ $action }}"
    class="space-y-5"
    x-data="{ selected: {{ Js::from(old('category', $transaction?->category->value)) }} }"
>
    @csrf

    @if ($method !== 'POST')
        @method($method)
    @endif

    {{-- Amount: first and largest, so recording is quick. --}}
    <x-form.field label="Amount" name="amount" required>
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-base font-medium text-ink-400">
                Rs.
            </span>

            <input
                type="number"
                name="amount"
                id="amount"
                inputmode="decimal"
                step="0.01"
                min="0.01"
                required
                autofocus
                placeholder="0"
                value="{{ old('amount', $transaction?->amount ? (float) $transaction->amount : '') }}"
                class="field-input tabular py-3.5 pl-12 text-2xl font-semibold"
                @error('amount') aria-invalid="true" @enderror
            >
        </div>
    </x-form.field>

    {{-- Category: tap targets rather than a dropdown. --}}
    <x-form.field label="Category" name="category" required>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            @foreach ($categories as $category)
                <label
                    class="flex cursor-pointer items-center gap-2.5 rounded-row border px-3 py-2.5 text-sm font-medium transition"
                    :class="selected === {{ Js::from($category->value) }}
                        ? 'border-blush-300 bg-blush-50 text-ink-800 ring-2 ring-blush-200'
                        : 'border-cream-200 bg-white text-ink-600 hover:border-cream-300 hover:bg-cream-50'"
                >
                    <input
                        type="radio"
                        name="category"
                        value="{{ $category->value }}"
                        x-model="selected"
                        class="sr-only"
                        required
                    >

                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-control"
                        style="background-color: {{ $category->colour() }}59; color: {{ $category->iconColour() }};"
                    >
                        <x-icon :name="$category->icon()" size="xs" />
                    </span>

                    <span class="truncate">{{ $category->label() }}</span>
                </label>
            @endforeach
        </div>
    </x-form.field>

    {{-- Who sent it, and in what currency — only asked for a remittance. --}}
    <div x-show="selected === 'remittance'" x-cloak class="grid gap-4 sm:grid-cols-[1fr_120px]">
        <x-form.field label="Sent by" name="remittance_sender" hint="Optional — who sent the money.">
            <x-form.input
                name="remittance_sender"
                :value="$transaction?->remittance_sender"
                maxlength="80"
                placeholder="Sita, from Dubai"
            />
        </x-form.field>

        <x-form.field
            label="Sent as"
            name="remittance_source_currency"
            hint="Optional. Display only — not converted."
        >
            <x-form.input
                name="remittance_source_currency"
                :value="$transaction?->remittance_source_currency"
                maxlength="8"
                placeholder="AED"
                class="uppercase placeholder:normal-case"
            />
        </x-form.field>
    </div>

    <x-form.field label="Date" name="nepali_date" required>
        <x-form.nepali-date :value="$transaction?->nepali_date?->toStorageString()" />
    </x-form.field>

    {{-- How the money moved: cash, a wallet, a bank. --}}
    <x-form.field label="Paid with" name="payment_method" hint="Optional — helps you see where your money sits.">
        <div
            x-data="{ method: {{ Js::from(old('payment_method', $transaction?->payment_method?->value)) }} }"
            class="flex flex-wrap gap-2"
        >
            <input type="hidden" name="payment_method" :value="method">

            @foreach (App\Domain\Transactions\Enums\PaymentMethod::all() as $method)
                <button
                    type="button"
                    x-on:click="method = (method === {{ Js::from($method->value) }} ? null : {{ Js::from($method->value) }})"
                    :class="method === {{ Js::from($method->value) }}
                        ? 'border-blush-300 bg-blush-50 text-ink-800 ring-2 ring-blush-200'
                        : 'border-cream-200 bg-white text-ink-600 hover:border-cream-300'"
                    class="flex items-center gap-1.5 rounded-row border px-3 py-2 text-sm font-semibold transition"
                >
                    <span style="color: {{ $method->iconColour() }};">
                        <x-icon :name="$method->icon()" size="xs" />
                    </span>
                    {{ $method->label() }}
                </button>
            @endforeach
        </div>
    </x-form.field>

    <x-form.field label="Note" name="description" hint="Optional — a few words to remember it by.">
        <x-form.input
            name="description"
            :value="$transaction?->description"
            maxlength="255"
            placeholder="{{ $isIncome ? 'Monthly salary' : 'Lunch with the team' }}"
        />
    </x-form.field>

    <div class="flex flex-wrap items-center gap-3 border-t border-cream-200 pt-5">
        <x-button variant="primary" size="lg" class="flex-1 sm:flex-none">
            {{ $submitLabel }}
        </x-button>

        <x-button :href="url()->previous()" variant="ghost" size="lg" type="button">
            Cancel
        </x-button>
    </div>
</form>
