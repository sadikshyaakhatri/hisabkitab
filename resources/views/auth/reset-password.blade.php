<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Set a new password</h1>
    <p class="mb-6 text-sm text-ink-500">Choose something long and hard to guess.</p>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-form.field label="Email" name="email" required>
            <x-form.input name="email" type="email" :value="$request->email" required autofocus autocomplete="username" />
        </x-form.field>

        <x-form.field label="New password" name="password" required>
            <input type="password" name="password" id="password" required autocomplete="new-password" class="field-input">
        </x-form.field>

        <x-form.field label="Confirm password" name="password_confirmation" required>
            <input
                type="password"
                name="password_confirmation"
                id="password_confirmation"
                required
                autocomplete="new-password"
                class="field-input"
            >
        </x-form.field>

        <x-button variant="primary" size="lg" class="w-full">Reset password</x-button>
    </form>
</x-guest-layout>
