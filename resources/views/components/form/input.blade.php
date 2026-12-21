@props([
    'name',
    'type' => 'text',
    'value' => null,
])

<input
    type="{{ $type }}"
    name="{{ $name }}"
    id="{{ $name }}"
    value="{{ old($name, $value) }}"
    @error($name) aria-invalid="true" @enderror
    {{ $attributes->class('field-input') }}
>
