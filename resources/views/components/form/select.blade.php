@props([
    'name',
    'value' => null,
])

<select
    name="{{ $name }}"
    id="{{ $name }}"
    @error($name) aria-invalid="true" @enderror
    {{ $attributes->class('field-input appearance-none bg-[length:1.1rem] bg-[right_1rem_center] bg-no-repeat pr-11') }}
    style="background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%239C93A6' stroke-width='2.5'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M19 9l-7 7-7-7'/%3E%3C/svg%3E&quot;);"
>
    {{ $slot }}
</select>
