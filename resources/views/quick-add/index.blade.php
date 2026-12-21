<x-app-layout title="Quick add">
    <div class="mx-auto max-w-3xl">
        <header class="mb-6">
            <a
                href="{{ route('dashboard') }}"
                class="mb-2 inline-flex items-center gap-1.5 text-sm font-semibold text-ink-400 transition hover:text-ink-600"
            >
                <x-icon name="arrow-right" size="sm" class="rotate-180" />
                Back to dashboard
            </a>

            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Quick add</h1>
            <p class="mt-1 text-sm text-ink-500">
                Pin the spends you want on the dashboard, and rename or re-price them.
                Any spare room is filled automatically from what you record most.
            </p>
        </header>

        {{-- Pinned --}}
        <x-card title="Pinned shortcuts" subtitle="These always show first, in this order" icon="zap" class="mb-5">
            @if ($pinned->isNotEmpty())
                <div class="-mx-2 divide-y divide-cream-200">
                    @foreach ($pinned as $index => $shortcut)
                        <div class="px-2 py-3">
                            <form method="POST" action="{{ route('quick-add.shortcuts.update', $shortcut) }}" class="flex flex-wrap items-end gap-2">
                                @csrf
                                @method('PATCH')

                                <span
                                    class="mb-1 flex h-10 w-10 shrink-0 items-center justify-center rounded-control"
                                    style="background-color: {{ $shortcut->category->colour() }}59; color: {{ $shortcut->category->iconColour() }};"
                                >
                                    <x-icon :name="$shortcut->category->icon()" size="sm" />
                                </span>

                                <div class="min-w-[7rem] flex-1">
                                    <label class="field-label text-xs" for="label-{{ $shortcut->id }}">Name</label>
                                    <input
                                        type="text"
                                        id="label-{{ $shortcut->id }}"
                                        name="label"
                                        value="{{ $shortcut->label }}"
                                        maxlength="40"
                                        placeholder="{{ $shortcut->category->label() }}"
                                        class="field-input py-2"
                                    >
                                </div>

                                <div class="w-28">
                                    <label class="field-label text-xs" for="amount-{{ $shortcut->id }}">Amount</label>
                                    <input
                                        type="number"
                                        id="amount-{{ $shortcut->id }}"
                                        name="amount"
                                        value="{{ (float) $shortcut->amount }}"
                                        step="0.01"
                                        min="0.01"
                                        required
                                        class="field-input tabular py-2"
                                    >
                                </div>

                                <div class="w-36">
                                    <label class="field-label text-xs" for="category-{{ $shortcut->id }}">Category</label>
                                    <select id="category-{{ $shortcut->id }}" name="category" class="field-input py-2">
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->value }}" @selected($shortcut->category === $category)>
                                                {{ $category->label() }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <x-button variant="primary" size="sm" class="mb-0.5">Save</x-button>
                            </form>

                            <div class="mt-2 flex flex-wrap items-center gap-1 pl-12">
                                @if (! $loop->first)
                                    <form method="POST" action="{{ route('quick-add.shortcuts.move', $shortcut) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="up">
                                        <button type="submit" class="rounded-control px-2 py-1 text-xs font-semibold text-ink-500 transition hover:bg-cream-200 hover:text-ink-800">
                                            ← Earlier
                                        </button>
                                    </form>
                                @endif

                                @if (! $loop->last)
                                    <form method="POST" action="{{ route('quick-add.shortcuts.move', $shortcut) }}">
                                        @csrf
                                        <input type="hidden" name="direction" value="down">
                                        <button type="submit" class="rounded-control px-2 py-1 text-xs font-semibold text-ink-500 transition hover:bg-cream-200 hover:text-ink-800">
                                            Later →
                                        </button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('quick-add.shortcuts.destroy', $shortcut) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-control px-2 py-1 text-xs font-semibold text-ink-400 transition hover:bg-blush-100 hover:text-blush-500">
                                        Unpin
                                    </button>
                                </form>

                                @if ($index >= $maxChips)
                                    <span class="chip bg-butter-100 text-ink-600">Beyond the {{ $maxChips }} shown</span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <x-empty-state
                    icon="zap"
                    title="Nothing pinned yet"
                    message="Pin a suggestion below, or add your own shortcut."
                />
            @endif
        </x-card>

        {{-- Learned suggestions --}}
        <x-card
            title="From your spending"
            subtitle="Recorded at least twice in the last 90 days"
            icon="trending-up"
            class="mb-5"
        >
            @if ($learned !== [])
                <div class="-mx-2 divide-y divide-cream-200">
                    @foreach ($learned as $suggestion)
                        <div class="flex flex-wrap items-center gap-3 px-2 py-2.5">
                            <span
                                class="flex h-9 w-9 shrink-0 items-center justify-center rounded-control"
                                style="background-color: {{ $suggestion->category->colour() }}59; color: {{ $suggestion->category->iconColour() }};"
                            >
                                <x-icon :name="$suggestion->category->icon()" size="sm" />
                            </span>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-800">{{ $suggestion->label() }}</p>
                                <p class="text-xs text-ink-500">{{ $suggestion->category->label() }}</p>
                            </div>

                            <p class="tabular shrink-0 text-sm font-bold text-ink-800">
                                Rs. {{ number_format($suggestion->amount) }}
                            </p>

                            <div class="flex shrink-0 items-center gap-2">
                                <form method="POST" action="{{ route('quick-add.shortcuts.store') }}">
                                    @csrf
                                    <input type="hidden" name="category" value="{{ $suggestion->category->value }}">
                                    <input type="hidden" name="amount" value="{{ $suggestion->amount }}">
                                    <input type="hidden" name="label" value="{{ $suggestion->description }}">
                                    <x-button variant="secondary" size="sm">Pin</x-button>
                                </form>

                                <form method="POST" action="{{ route('quick-add.shortcuts.store') }}">
                                    @csrf
                                    <input type="hidden" name="category" value="{{ $suggestion->category->value }}">
                                    <input type="hidden" name="amount" value="{{ $suggestion->amount }}">
                                    <input type="hidden" name="label" value="{{ $suggestion->description }}">
                                    <input type="hidden" name="is_hidden" value="1">
                                    <x-button variant="ghost" size="sm">Hide</x-button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-sm text-ink-500">
                    Nothing learned yet — record the same spend twice and it will appear here.
                </p>
            @endif
        </x-card>

        {{-- Hidden --}}
        @if ($hidden->isNotEmpty())
            <x-card title="Hidden" subtitle="Kept out of the quick-add row" icon="circle-pause" class="mb-5">
                <div class="flex flex-wrap gap-2">
                    @foreach ($hidden as $shortcut)
                        <form method="POST" action="{{ route('quick-add.shortcuts.destroy', $shortcut) }}">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="chip border border-cream-300 bg-white text-ink-600 transition hover:border-sage-300 hover:bg-sage-100"
                            >
                                {{ $shortcut->displayLabel() }}
                                <span class="tabular text-ink-400">Rs. {{ number_format((float) $shortcut->amount) }}</span>
                                <span class="font-normal text-ink-400">· unhide</span>
                            </button>
                        </form>
                    @endforeach
                </div>
            </x-card>
        @endif

        {{-- Add your own --}}
        <x-card title="Add a shortcut" icon="plus">
            <form method="POST" action="{{ route('quick-add.shortcuts.store') }}" class="flex flex-wrap items-end gap-3">
                @csrf

                <x-form.field label="Name" name="label" class="min-w-[8rem] flex-1">
                    <x-form.input name="label" :value="old('label')" maxlength="40" placeholder="Momo" class="py-2.5" />
                </x-form.field>

                <x-form.field label="Amount" name="amount" class="w-32" required>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-sm font-medium text-ink-400">
                            Rs.
                        </span>
                        <input
                            type="number"
                            name="amount"
                            id="amount"
                            step="0.01"
                            min="0.01"
                            required
                            placeholder="120"
                            value="{{ old('amount') }}"
                            class="field-input tabular py-2.5 pl-10"
                        >
                    </div>
                </x-form.field>

                <x-form.field label="Category" name="category" class="w-40" required>
                    <x-form.select name="category" class="py-2.5" required>
                        @foreach ($categories as $category)
                            <option value="{{ $category->value }}" @selected(old('category') === $category->value)>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </x-form.select>
                </x-form.field>

                <x-button variant="primary" size="md">Pin it</x-button>
            </form>
        </x-card>
    </div>
</x-app-layout>
