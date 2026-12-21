@php
    use App\Support\NepaliDate\NepaliDate;

    $today = NepaliDate::today();
@endphp

<x-app-layout title="Settings">
    <div class="mx-auto max-w-2xl">
        <header class="mb-6">
            <h1 class="text-2xl font-semibold tracking-tight text-ink-900">Settings</h1>
            <p class="mt-1 text-sm text-ink-500">Manage your account.</p>
        </header>

        {{-- Profile summary --}}
        <x-card class="mb-5">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-section bg-blush-100 text-xl font-bold text-blush-500">
                    {{ Str::upper(Str::substr($user->name, 0, 1)) }}
                </span>

                <div class="min-w-0">
                    <p class="truncate text-base font-semibold text-ink-900">{{ $user->name }}</p>
                    <p class="truncate text-sm text-ink-500">{{ $user->email }}</p>
                    <p class="font-nepali mt-1 text-xs text-ink-400" lang="ne">
                        {{ $today->toNepaliString() }}
                    </p>
                </div>
            </div>
        </x-card>

        <div class="space-y-5">
            <x-card title="Profile" icon="settings">
                @include('profile.partials.update-profile-information-form')
            </x-card>

            <x-card title="Password" icon="circle-check">
                @include('profile.partials.update-password-form')
            </x-card>

            <x-card title="Delete account" icon="trash-2">
                @include('profile.partials.delete-user-form')
            </x-card>
        </div>
    </div>
</x-app-layout>
