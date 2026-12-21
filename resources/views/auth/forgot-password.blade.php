<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Forgot your password?</h1>
    <p class="mb-6 text-sm text-ink-500">
        Enter your email and we'll send a link to choose a new one.
    </p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-form.field label="Email" name="email" required>
            <x-form.input name="email" type="email" required autofocus />
        </x-form.field>

        <x-button variant="primary" size="lg" class="w-full">Email reset link</x-button>

        <p class="pt-1 text-center text-sm text-ink-500">
            <a href="{{ route('login') }}" class="font-medium text-brand-700 transition hover:text-brand-800">
                Back to log in
            </a>
        </p>
    </form>
</x-guest-layout>
