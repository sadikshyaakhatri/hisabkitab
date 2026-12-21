@php
    use App\Domain\Transactions\Enums\TransactionType;
    use App\Support\NepaliDate\NepaliDate;
@endphp

<x-app-layout title="Recurring">
    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Recurring</h1>
        <p class="mt-1 text-sm text-ink-500">
            Salary, rent, internet, an EMI — set it once and confirm it each month.
        </p>
    </header>

    {{-- Due right now --}}
    @if ($due !== [])
        <x-card
            title="Due this month"
            subtitle="Nothing is recorded until you confirm it"
            icon="clock"
            class="mb-5"
        >
            <x-due-rules :due="$due" />
        </x-card>
    @endif

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Existing rules --}}
        <x-card title="Your recurring items" icon="repeat" class="lg:col-span-3">
            <x-slot:action>
                <div class="tabular text-right text-xs text-ink-500">
                    <p><span class="font-semibold text-sage-500">+ Rs. {{ number_format($monthlyIncome) }}</span> in</p>
                    <p><span class="font-semibold text-ink-700">- Rs. {{ number_format($monthlyExpenses) }}</span> out</p>
                </div>
            </x-slot:action>

            @if ($rules->isNotEmpty())
                <div class="-mx-2 divide-y divide-cream-200">
                    @foreach ($rules as $rule)
                        @php $isIncome = $rule->type === TransactionType::Income; @endphp

                        <div class="flex flex-wrap items-center gap-3 px-2 py-3 {{ $rule->is_active ? '' : 'opacity-55' }}">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control"
                                style="background-color: {{ $rule->category->colour() }}59; color: {{ $rule->category->iconColour() }};"
                            >
                                <x-icon :name="$rule->category->icon()" size="sm" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-800">
                                    {{ $rule->label() }}
                                    @unless ($rule->is_active)
                                        <span class="chip ml-1 bg-cream-200 text-ink-500">Paused</span>
                                    @endunless
                                </p>

                                <p class="mt-0.5 flex flex-wrap items-center text-xs text-ink-500">
                                    <span>{{ $rule->category->label() }}</span>
                                    <span class="meta-rule" aria-hidden="true"></span>
                                    <span>day <span class="font-nepali" lang="ne">{{ NepaliDate::toNepaliDigits($rule->day_of_month) }}</span> of each month</span>
                                </p>
                            </div>

                            <p class="tabular shrink-0 text-sm font-bold {{ $isIncome ? 'text-sage-500' : 'text-ink-800' }}">
                                {{ $rule->type->sign() }} Rs. {{ number_format((float) $rule->amount) }}
                            </p>

                            <div class="flex shrink-0 items-center gap-1">
                                <form method="POST" action="{{ route('recurring.toggle', $rule) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button
                                        type="submit"
                                        class="rounded-control p-2 text-ink-400 transition hover:bg-cream-200 hover:text-ink-700"
                                        aria-label="{{ $rule->is_active ? 'Pause' : 'Resume' }} {{ $rule->label() }}"
                                    >
                                        <x-icon :name="$rule->is_active ? 'pause' : 'play'" size="sm" />
                                    </button>
                                </form>

                                <form
                                    method="POST"
                                    action="{{ route('recurring.destroy', $rule) }}"
                                    onsubmit="return confirm('Remove {{ addslashes($rule->label()) }}? Transactions already recorded from it are kept.')"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        class="rounded-control p-2 text-ink-400 transition hover:bg-blush-100 hover:text-blush-500"
                                        aria-label="Remove {{ $rule->label() }}"
                                    >
                                        <x-icon name="trash-2" size="sm" />
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state
                    icon="repeat"
                    title="Nothing recurring yet"
                    message="Add the bills you pay every month so you stop typing them out."
                />
            @endif
        </x-card>

        {{-- Add a rule --}}
        <x-card title="Add a recurring item" icon="plus" class="lg:col-span-2">
            @php
                $categoryOptions = [
                    'income' => collect($incomeCategories)
                        ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                        ->values(),
                    'expense' => collect($expenseCategories)
                        ->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()])
                        ->values(),
                ];
            @endphp

            <form
                method="POST"
                action="{{ route('recurring.store') }}"
                class="space-y-4"
                x-data="{
                    type: {{ Js::from(old('type', 'expense')) }},
                    preselected: {{ Js::from(old('category')) }},
                    categories: {{ Js::from($categoryOptions) }},
                }"
            >
                @csrf

                <x-form.field label="Type" name="type" required>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (TransactionType::cases() as $option)
                            <label
                                class="flex cursor-pointer items-center justify-center gap-2 rounded-row border px-3 py-2.5 text-sm font-semibold transition"
                                :class="type === '{{ $option->value }}'
                                    ? 'border-blush-300 bg-blush-50 text-ink-800 ring-2 ring-blush-200'
                                    : 'border-cream-200 bg-white text-ink-600 hover:border-cream-300'"
                            >
                                <input type="radio" name="type" value="{{ $option->value }}" x-model="type" class="sr-only">
                                <x-icon :name="$option->icon()" size="sm" />
                                {{ $option->label() }}
                            </label>
                        @endforeach
                    </div>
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
                            inputmode="decimal"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="4500"
                            value="{{ old('amount') }}"
                            class="field-input tabular py-2.5 pl-11 text-lg font-semibold"
                        >
                    </div>
                </x-form.field>

                {{-- Rebuilt from the list for the chosen type, so the options
                     always match what the server will accept. --}}
                <x-form.field label="Category" name="category" required>
                    <select name="category" id="category" required class="field-input py-2.5">
                        <template x-for="option in categories[type]" :key="option.value">
                            <option :value="option.value" x-text="option.label" :selected="option.value === preselected"></option>
                        </template>
                    </select>
                </x-form.field>

                <x-form.field
                    label="Day of the Nepali month"
                    name="day_of_month"
                    hint="Days past the month's length fall on its last day."
                    required
                >
                    <x-form.select name="day_of_month" class="py-2.5" required>
                        @for ($day = 1; $day <= 32; $day++)
                            <option value="{{ $day }}" @selected((int) old('day_of_month', 1) === $day)>
                                {{ NepaliDate::toNepaliDigits($day) }}
                            </option>
                        @endfor
                    </x-form.select>
                </x-form.field>

                <x-form.field label="Paid with" name="payment_method" hint="Optional — carried onto each confirmed entry.">
                    <x-form.select name="payment_method" class="py-2.5">
                        <option value="">Not set</option>
                        @foreach (App\Domain\Transactions\Enums\PaymentMethod::all() as $method)
                            <option value="{{ $method->value }}" @selected(old('payment_method') === $method->value)>
                                {{ $method->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-form.field label="Note" name="description" hint="Optional — what this is for.">
                    <x-form.input name="description" :value="old('description')" maxlength="255" placeholder="Room rent" />
                </x-form.field>

                <x-button variant="primary" size="md" class="w-full">Save recurring item</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
