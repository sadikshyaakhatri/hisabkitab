<x-guest-layout>
    <h1 class="mb-1 text-xl font-semibold tracking-tight text-ink-900">Verify your email</h1>

    <p class="mb-5 text-sm text-ink-500">
        We've sent a verification link to your email address. Didn't receive it?
        We can send another.
    </p>

    @if (session('status') === 'verification-link-sent')
        <p class="mb-5 rounded-row border border-positive-100 bg-positive-50 px-4 py-3 text-sm font-medium text-positive-700">
            A new verification link has been sent.
        </p>
    @endif

    <div class="flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <x-button variant="primary">Resend email</x-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <x-button variant="ghost">Log out</x-button>
        </form>
    </div>
</x-guest-layout>
