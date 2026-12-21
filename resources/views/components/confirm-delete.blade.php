@props(['transaction'])

@php
    $name = $transaction->description ?: $transaction->category->label();
@endphp

<div x-data="{ open: false }" class="contents">
    <button
        type="button"
        x-on:click="open = true"
        class="rounded-control p-2 text-ink-400 transition hover:bg-negative-50 hover:text-negative-600"
        aria-label="Delete {{ $name }}"
    >
        <x-icon name="trash-2" size="sm" />
    </button>

    <x-modal title="Delete this transaction?" icon="circle-alert">
        <p class="tabular mb-1 text-sm text-ink-600">
            <span class="font-semibold text-ink-900">{{ $name }}</span>
            — Rs. {{ number_format((float) $transaction->amount) }}
        </p>
        <p class="font-nepali mb-5 text-sm text-ink-500" lang="ne">
            {{ $transaction->nepali_date->toNepaliString() }}
        </p>

        <p class="mb-5 text-sm text-ink-500">This can't be undone.</p>

        <div class="flex justify-end gap-2">
            <x-button type="button" variant="secondary" size="sm" x-on:click="open = false">
                Cancel
            </x-button>

            <form method="POST" action="{{ route('transactions.destroy', $transaction) }}">
                @csrf
                @method('DELETE')
                <x-button variant="danger" size="sm">Delete</x-button>
            </form>
        </div>
    </x-modal>
</div>
