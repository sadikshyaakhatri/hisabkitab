<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Welcome back</h1>
    <p class="mb-6 text-sm text-ink-500">Log in to your account.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-form.field label="Email" name="email" required>
            <x-form.input name="email" type="email" required autofocus autocomplete="username" />
        </x-form.field>

        <x-form.field label="Password" name="password" required>
            <input
                type="password"
                name="password"
                id="password"
                required
                autocomplete="current-password"
                class="field-input"
            >
        </x-form.field>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <label for="remember_me" class="inline-flex cursor-pointer items-center gap-2">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    class="rounded border-cream-300 text-brand-700 focus:ring-brand-600/20"
                >
                <span class="text-sm text-ink-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-ink-500 transition hover:text-ink-800">
                    Forgot password?
                </a>
            @endif
        </div>

        <x-button variant="primary" size="lg" class="w-full">Log in</x-button>

        <p class="pt-1 text-center text-sm text-ink-500">
            Don't have an account?
            <a href="{{ route('register') }}" class="font-medium text-brand-700 transition hover:text-brand-800">
                Create one
            </a>
        </p>
    </form>
</x-guest-layout>
