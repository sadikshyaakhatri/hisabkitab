@props([
    'message' => null,
])

@if ($message)
    <div
        x-data="{ shown: true }"
        x-show="shown"
        x-transition.duration.200ms
        x-init="setTimeout(() => shown = false, 4000)"
        class="animate-rise mb-5 flex items-center gap-3 rounded-row border border-positive-100 bg-positive-50 px-4 py-3 text-sm font-medium text-positive-700"
        role="status"
    >
        <x-icon name="circle-check" size="sm" />
        <p class="flex-1">{{ $message }}</p>

        <button
            type="button"
            x-on:click="shown = false"
            class="rounded-control p-1 text-positive-600 transition hover:bg-positive-100"
            aria-label="Dismiss message"
        >
            <x-icon name="x" size="xs" />
        </button>
    </div>
@endif
