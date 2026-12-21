@php
    use App\Support\NepaliDate\NepaliDate;

    $today = NepaliDate::today();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'HisabKitab') }}</title>

    <meta name="theme-color" content="#FDF8F1">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=mukta:400,500,600,700|bricolage-grotesque:600,700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>[x-cloak] { display: none !important; }</style>
</head>

<body class="font-sans antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
        <a href="{{ route('welcome') }}" class="mb-6 flex flex-col items-center gap-2">
            <span class="flex h-12 w-12 items-center justify-center rounded-section bg-blush-200 text-ink-700">
                <x-icon name="wallet" size="lg" />
            </span>
            <span class="font-display text-xl font-bold tracking-tight text-ink-900">HisabKitab</span>
            <span class="font-nepali text-sm text-ink-500" lang="ne">{{ $today->toNepaliString() }}</span>
        </a>

        <div class="sheet animate-rise w-full max-w-md p-7">
            {{ $slot }}
        </div>

        <p class="mt-6 text-xs text-ink-400">
            Personal finance tracking for Nepal
        </p>
    </div>
</body>
</html>
