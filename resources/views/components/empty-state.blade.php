@props([
    'icon' => 'inbox',
    'title',
    'message' => null,
])

<div class="flex flex-col items-center justify-center rounded-section border border-dashed border-cream-300 bg-cream-50/60 px-6 py-10 text-center">
    <span class="mb-3 flex h-10 w-10 items-center justify-center rounded-full bg-cream-200 text-ink-400">
        <x-icon :name="$icon" size="md" />
    </span>

    <p class="text-sm font-semibold text-ink-800">{{ $title }}</p>

    @if ($message)
        <p class="mt-1 max-w-xs text-sm text-ink-500">{{ $message }}</p>
    @endif

    @isset($action)
        <div class="mt-4">{{ $action }}</div>
    @endisset
</div>
