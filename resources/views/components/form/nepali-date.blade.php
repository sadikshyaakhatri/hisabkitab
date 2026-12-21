@props([
    'name' => 'nepali_date',
    'value' => null,
])

@php
    use App\Support\NepaliDate\NepaliDate;
    use App\Support\NepaliDate\NepaliDateConverter;

    $today = NepaliDate::today();
    $selected = old($name, $value) ?: $today->toStorageString();
@endphp

<div
    x-data="nepaliDatePicker(
        {{ Js::from(NepaliDateConverter::calendarTable()) }},
        {{ Js::from($selected) }},
        {{ Js::from($today->toStorageString()) }}
    )"
    class="rounded-row border border-cream-200 bg-cream-50 p-3.5"
>
    <input type="hidden" name="{{ $name }}" :value="value">

    <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-1">
        <p class="font-nepali text-lg font-semibold text-ink-900" x-text="nepaliLabel" lang="ne"></p>

        <button
            type="button"
            x-on:click="goToToday()"
            x-show="!isToday"
            x-cloak
            class="rounded-control bg-white px-2.5 py-1 text-xs font-medium text-ink-600 ring-1 ring-cream-300 transition hover:bg-cream-50 hover:text-ink-900"
        >
            आज · Today
        </button>
    </div>

    <div class="grid grid-cols-[1.4fr_0.8fr_1fr] gap-2">
        <select
            x-model.number="month"
            x-on:change="clampDay()"
            aria-label="Nepali month"
            class="field-input px-3 py-2"
        >
            <template x-for="(label, index) in monthsNp" :key="index">
                <option :value="index + 1" x-text="label" lang="ne"></option>
            </template>
        </select>

        <select x-model.number="day" aria-label="Nepali day" class="field-input px-3 py-2">
            <template x-for="d in days" :key="d">
                <option :value="d" x-text="toNepaliDigits(d)" lang="ne"></option>
            </template>
        </select>

        <select
            x-model.number="year"
            x-on:change="clampDay()"
            aria-label="Nepali year"
            class="field-input px-3 py-2"
        >
            <template x-for="y in years" :key="y">
                <option :value="y" x-text="toNepaliDigits(y)" lang="ne"></option>
            </template>
        </select>
    </div>

    <p class="mt-2.5 flex items-center gap-1.5 text-xs text-ink-500">
        <x-icon name="calendar" size="xs" />
        <span x-text="englishLabel"></span>
    </p>
</div>

@error($name)
    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-negative-600">
        <x-icon name="circle-alert" size="xs" />
        {{ $message }}
    </p>
@enderror
