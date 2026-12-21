@php
    use App\Support\NepaliDate\NepaliDate;

    $today = NepaliDate::today();
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>HisabKitab · Personal finance for Nepal</title>

    <meta name="theme-color" content="#FDF8F1">

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link
        href="https://fonts.bunny.net/css?family=mukta:400,500,600,700|bricolage-grotesque:600,700&display=swap"
        rel="stylesheet"
    >

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="font-sans antialiased">
    <div class="flex min-h-screen flex-col items-center justify-center px-5 py-12">
        <main class="animate-rise w-full max-w-2xl text-center">
            <span class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-section bg-blush-200 text-ink-700">
                <x-icon name="wallet" size="xl" />
            </span>

            <h1 class="font-display text-4xl font-bold tracking-tight text-ink-900 sm:text-5xl">
                HisabKitab
            </h1>

            <p class="font-nepali mt-3 text-xl font-medium text-ink-700" lang="ne">
                {{ $today->toNepaliString() }}
            </p>

            <p class="text-sm text-ink-400">{{ $today->toAd()->format('F j, Y') }}</p>

            <p class="mx-auto mt-6 max-w-lg text-base leading-relaxed text-ink-600">
                Track your income and expenses in the Bikram Sambat calendar —
                the way you actually think about the month.
            </p>

            <div class="mt-8 flex flex-wrap items-center justify-center gap-3">
                @auth
                    <x-button :href="route('dashboard')" variant="primary" size="lg">
                        Go to dashboard
                        <x-icon name="arrow-right" size="sm" />
                    </x-button>
                @else
                    <x-button :href="route('register')" variant="primary" size="lg">
                        Get started
                        <x-icon name="arrow-right" size="sm" />
                    </x-button>

                    <x-button :href="route('login')" variant="secondary" size="lg">
                        Log in
                    </x-button>
                @endauth
            </div>

            <div class="mt-12 grid gap-3 text-left sm:grid-cols-3">
                @foreach ([
                    ['calendar', 'Nepali dates', 'Record in Bikram Sambat, stored in Gregorian for accurate sorting.'],
                    ['zap', 'Fast entry', 'One-tap shortcuts for the spends you make every day.'],
                    ['target', 'Budgets', 'Set a monthly limit and see what is safe to spend today.'],
                ] as [$icon, $title, $copy])
                    <div class="sheet p-4">
                        <span class="flex h-9 w-9 items-center justify-center rounded-control bg-blush-100 text-blush-500">
                            <x-icon :name="$icon" size="sm" />
                        </span>
                        <p class="mt-2.5 text-sm font-semibold text-ink-900">{{ $title }}</p>
                        <p class="mt-1 text-xs leading-relaxed text-ink-500">{{ $copy }}</p>
                    </div>
                @endforeach
            </div>
        </main>
    </div>
</body>
</html>
