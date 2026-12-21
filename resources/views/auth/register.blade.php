<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Create your account</h1>
    <p class="mb-6 text-sm text-ink-500">Start tracking your income and expenses.</p>

    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf

        <x-form.field label="Name" name="name" required>
            <x-form.input name="name" required autofocus autocomplete="name" placeholder="Your name" />
        </x-form.field>

        <x-form.field label="Email" name="email" required>
            <x-form.input name="email" type="email" required autocomplete="username" />
        </x-form.field>

        <x-form.field label="Password" name="password" required>
            <input
                type="password"
                name="password"
                id="password"
                required
                autocomplete="new-password"
                class="field-input"
            >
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

        <x-button variant="primary" size="lg" class="w-full">Create account</x-button>

        <p class="pt-1 text-center text-sm text-ink-500">
            Already have an account?
            <a href="{{ route('login') }}" class="font-medium text-brand-700 transition hover:text-brand-800">
                Log in
            </a>
        </p>
    </form>
</x-guest-layout>
