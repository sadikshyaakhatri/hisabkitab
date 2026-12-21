@props(['status'])

@if ($status)
    <div {{ $attributes->class('rounded-row border border-positive-100 bg-positive-50 px-4 py-3 text-sm font-medium text-positive-700') }}>
        {{ $status }}
    </div>
@endif
