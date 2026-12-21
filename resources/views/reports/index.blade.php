@php
    use App\Support\NepaliDate\NepaliDate;

    $peak = $report->peakMonthSpending();
@endphp

<x-app-layout title="Reports">
    <header class="mb-6 flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">
                Fiscal year {{ $fiscalYear->label() }}
            </h1>
            <p class="mt-1 text-sm text-ink-500">
                <span class="font-nepali" lang="ne">आर्थिक वर्ष {{ $fiscalYear->labelNepali() }}</span>
                — {{ $fiscalYear->start()->toRomanisedString() }} to {{ $fiscalYear->end()->toRomanisedString() }}
            </p>
        </div>

        <form method="GET" action="{{ route('reports.index') }}" class="flex items-end gap-2">
            <x-form.field label="Year" name="fiscal_year" class="w-40">
                <x-form.select name="fiscal_year" class="py-2">
                    @foreach ($options as $option)
                        <option value="{{ $option->startYear }}" @selected($option->startYear === $fiscalYear->startYear)>
                            {{ $option->label() }}
                        </option>
                    @endforeach
                </x-form.select>
            </x-form.field>

            <x-button variant="secondary" size="sm" class="mb-0.5">Show</x-button>
        </form>
    </header>

    @if ($report->hasActivity())
        {{-- Year totals --}}
        <div class="sheet mb-5 divide-y divide-cream-100 px-4">
            <x-stat-card label="Income" icon="trending-up" tone="positive" :amount="$report->income" />

            <x-stat-card
                label="Expenses"
                icon="trending-down"
                tone="negative"
                :amount="$report->expenses"
                :caption="'Average Rs. ' . number_format($report->averageMonthlySpending()) . ' a month'"
            />

            <x-stat-card label="Balance" icon="wallet" tone="brand" :amount="$report->balance()" />
        </div>

        {{-- Month by month --}}
        <x-card title="Month by month" subtitle="Spending across the fiscal year, Shrawan to Asar" icon="chart-column" class="mb-5">
            <div class="overflow-x-auto">
                <div class="flex min-w-[640px] items-end gap-2" style="height: 190px;">
                    @foreach ($report->months as $month)
                        <div class="flex flex-1 flex-col items-center justify-end gap-2" style="height: 100%;">
                            @if (! $month->isEmpty())
                                <p class="tabular whitespace-nowrap text-[10px] font-semibold text-ink-500">
                                    {{ number_format($month->expenses) }}
                                </p>
                            @endif

                            <div
                                @class([
                                    'w-full rounded-t-lg transition-all duration-500',
                                    'bg-blush-300' => ! $month->isEmpty(),
                                    'bg-cream-200' => $month->isEmpty(),
                                ])
                                style="height: {{ max(2, $month->barHeight($peak)) }}%;"
                                title="{{ NepaliDate::MONTHS_EN[$month->month->month] }} — Rs. {{ number_format($month->expenses) }}"
                            ></div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-2 flex min-w-[640px] gap-2 border-t border-cream-200 pt-2">
                    @foreach ($report->months as $month)
                        <p class="font-nepali flex-1 text-center text-[11px] text-ink-500" lang="ne">
                            {{ NepaliDate::MONTHS_NP[$month->month->month] }}
                        </p>
                    @endforeach
                </div>
            </div>
        </x-card>

        <div class="grid gap-5 lg:grid-cols-5">
            {{-- Categories --}}
            <x-card title="Where it went" subtitle="Across the whole year" icon="chart-pie" class="lg:col-span-3">
                @if ($report->categories !== [])
                    <ul class="space-y-2.5">
                        @foreach ($report->categories as $slice)
                            <li class="flex items-center gap-3">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control"
                                    style="background-color: {{ $slice->category->colour() }}59; color: {{ $slice->category->iconColour() }};"
                                >
                                    <x-icon :name="$slice->category->icon()" size="xs" />
                                </span>

                                <span class="flex-1 truncate text-sm font-semibold text-ink-700">
                                    {{ $slice->category->label() }}
                                </span>

                                <span class="tabular shrink-0 text-sm font-bold text-ink-800">
                                    Rs. {{ number_format($slice->amount) }}
                                </span>

                                <span class="tabular w-12 shrink-0 text-right text-xs text-ink-400">
                                    {{ $slice->percentage }}%
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-500">No spending recorded this year.</p>
                @endif
            </x-card>

            {{-- Payment methods --}}
            <x-card
                title="How you paid"
                subtitle="Where the money ran through"
                icon="wallet"
                class="lg:col-span-2"
            >
                @if ($report->paymentMethods !== [])
                    <div class="mb-4 flex h-2.5 w-full gap-0.5 overflow-hidden rounded-full bg-cream-200">
                        @foreach ($report->paymentMethods as $slice)
                            <div
                                class="h-full"
                                style="width: {{ $slice->percentage }}%; background-color: {{ $slice->colour() }};"
                                title="{{ $slice->label() }} — {{ $slice->percentage }}%"
                            ></div>
                        @endforeach
                    </div>

                    {{-- Amount and share stack on the right so the method name
                         keeps its full width in this narrower card. --}}
                    <ul class="space-y-2.5">
                        @foreach ($report->paymentMethods as $slice)
                            <li class="flex items-center gap-2.5">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control"
                                    style="background-color: {{ $slice->colour() }}59; color: {{ $slice->iconColour() }};"
                                >
                                    <x-icon :name="$slice->icon()" size="xs" />
                                </span>

                                <span class="min-w-0 flex-1 text-sm font-semibold {{ $slice->method ? 'text-ink-700' : 'text-ink-400' }}">
                                    {{ $slice->label() }}
                                </span>

                                <span class="shrink-0 text-right">
                                    <span class="tabular block text-sm font-bold text-ink-800">
                                        Rs. {{ number_format($slice->amount) }}
                                    </span>
                                    <span class="tabular block text-[11px] text-ink-400">
                                        {{ $slice->percentage }}%
                                    </span>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="text-sm text-ink-500">Nothing to break down yet.</p>
                @endif
            </x-card>
        </div>
    @else
        <x-card>
            <x-empty-state
                icon="calendar-range"
                title="Nothing recorded in {{ $fiscalYear->label() }}"
                message="Nepal's fiscal year runs Shrawan to Asar. Pick another year, or start recording."
            >
                <x-slot:action>
                    <x-button :href="route('expenses.create')" variant="primary" size="sm">Add an expense</x-button>
                </x-slot:action>
            </x-empty-state>
        </x-card>
    @endif
</x-app-layout>
