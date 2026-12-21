<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' · ' : '' }}{{ config('app.name', 'HisabKitab') }}</title>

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
    <a href="#main" class="skip-link">Skip to content</a>

    <div class="flex min-h-screen w-full">
        {{-- Sidebar, desktop only --}}
        <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col border-r border-cream-200 bg-white px-3 py-5 lg:flex">
            <a href="{{ route('dashboard') }}" class="mb-6 flex items-center gap-2.5 px-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-row bg-blush-200 text-ink-700">
                    <x-icon name="wallet" size="sm" />
                </span>
                <span class="text-lg font-bold tracking-tight text-ink-900">HisabKitab</span>
            </a>

            @include('layouts.navigation')
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Mobile header --}}
            <header class="sticky top-0 z-40 flex items-center justify-between border-b border-cream-200 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
                    <span class="flex h-8 w-8 items-center justify-center rounded-control bg-blush-200 text-ink-700">
                        <x-icon name="wallet" size="xs" />
                    </span>
                    <span class="text-base font-bold tracking-tight text-ink-900">HisabKitab</span>
                </a>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-row px-2.5 py-1.5 text-xs font-medium text-ink-500 ring-1 ring-cream-300 transition hover:bg-cream-50 hover:text-ink-700"
                    >
                        <x-icon name="log-out" size="xs" />
                        Log out
                    </button>
                </form>
            </header>

            <main id="main" class="mx-auto w-full max-w-6xl flex-1 px-4 pb-24 pt-5 sm:px-6 lg:px-8 lg:pb-10 lg:pt-8">
                <x-alert :message="session('status')" />

                {{ $slot }}
            </main>
        </div>
    </div>

    {{-- Mobile bottom navigation --}}
    <nav
        class="fixed inset-x-0 bottom-0 z-40 border-t border-cream-200 bg-white lg:hidden"
        aria-label="Main"
    >
        @php
            $mobileLinks = [
                ['route' => 'dashboard', 'icon' => 'layout-dashboard', 'label' => 'Home'],
                ['route' => 'transactions.index', 'icon' => 'receipt-text', 'label' => 'Ledger'],
                ['route' => 'expenses.create', 'icon' => 'plus', 'label' => 'Add'],
                ['route' => 'budgets.index', 'icon' => 'target', 'label' => 'Budget'],
                ['route' => 'profile.edit', 'icon' => 'settings', 'label' => 'Settings'],
            ];
        @endphp

        <div class="mx-auto flex max-w-lg items-stretch justify-between px-2 py-1.5">
            @foreach ($mobileLinks as $link)
                @php $isActive = request()->routeIs($link['route']); @endphp

                <a
                    href="{{ route($link['route']) }}"
                    @if ($isActive) aria-current="page" @endif
                    class="flex min-h-[44px] flex-1 flex-col items-center justify-center gap-1 rounded-row px-1 py-1.5 text-[11px] font-semibold transition-colors duration-150
                        {{ $isActive ? 'bg-blush-100 text-ink-800' : 'text-ink-500 hover:text-ink-800' }}"
                >
                    <x-icon :name="$link['icon']" size="md" />
                    <span>{{ $link['label'] }}</span>
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
