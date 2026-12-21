@props([
    'label' => null,
    'name' => null,
    'hint' => null,
    'required' => false,
])

<div {{ $attributes->class('w-full') }}>
    @if ($label)
        <label class="field-label" for="{{ $name }}">
            {{ $label }}
            @if ($required)
                <span class="text-negative-600" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    {{ $slot }}

    @if ($hint)
        <p class="mt-1.5 text-xs text-ink-500">{{ $hint }}</p>
    @endif

    @error($name)
        <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-negative-600">
            <x-icon name="circle-alert" size="xs" />
            {{ $message }}
        </p>
    @enderror
</div>
