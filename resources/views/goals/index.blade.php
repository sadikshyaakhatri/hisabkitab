<x-app-layout title="Goals">
    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Saving up</h1>
        <p class="mt-1 text-sm text-ink-500">
            Turn a big one-off cost into a monthly one. Set a target and a date,
            and put a little aside each month.
        </p>
    </header>

    <div class="grid gap-5 lg:grid-cols-5">
        {{-- Goals --}}
        <div class="space-y-4 lg:col-span-3">
            @forelse ($progress as $item)
                <x-goal-card :progress="$item" />
            @empty
                <x-card>
                    <x-empty-state
                        icon="piggy-bank"
                        title="No goals yet"
                        message="Dashain, a wedding, a new phone — anything with a date and a price."
                    />
                </x-card>
            @endforelse
        </div>

        {{-- Add --}}
        <x-card title="Start a goal" icon="flag" class="lg:col-span-2">
            <form method="POST" action="{{ route('goals.store') }}" class="space-y-4" x-data="{ name: {{ Js::from(old('name', '')) }} }">
                @csrf

                <x-form.field label="What for?" name="name" required>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        x-model="name"
                        maxlength="60"
                        required
                        placeholder="Dashain"
                        class="field-input py-2.5"
                    >

                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($suggestedNames as $suggestion => $hint)
                            <button
                                type="button"
                                x-on:click="name = {{ Js::from($suggestion) }}"
                                :class="name === {{ Js::from($suggestion) }}
                                    ? 'border-blush-300 bg-blush-100 text-ink-800'
                                    : 'border-cream-300 bg-white text-ink-500 hover:border-blush-200 hover:bg-blush-50'"
                                class="chip border transition"
                                title="{{ $hint }}"
                            >{{ $suggestion }}</button>
                        @endforeach
                    </div>
                </x-form.field>

                <x-form.field label="Target amount" name="target_amount" required>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-sm font-medium text-ink-400">
                            Rs.
                        </span>
                        <input
                            type="number"
                            name="target_amount"
                            id="target_amount"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="25000"
                            value="{{ old('target_amount') }}"
                            class="field-input tabular py-2.5 pl-11 text-lg font-semibold"
                        >
                    </div>
                </x-form.field>

                <x-form.field
                    label="Needed by"
                    name="target_nepali_date"
                    hint="Festival dates are set each year by the lunar calendar, so pick the date yourself."
                    required
                >
                    <x-form.nepali-date name="target_nepali_date" />
                </x-form.field>

                <x-button variant="primary" size="md" class="w-full">Set the goal</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
