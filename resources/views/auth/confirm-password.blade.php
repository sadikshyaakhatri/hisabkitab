<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Confirm your password</h1>
    <p class="mb-6 text-sm text-ink-500">Please confirm your password to continue.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        <x-form.field label="Password" name="password" required>
            <input type="password" name="password" id="password" required autofocus autocomplete="current-password" class="field-input">
        </x-form.field>

        <x-button variant="primary" size="lg" class="w-full">Confirm</x-button>
    </form>
</x-guest-layout>
