<form id="send-verification" method="post" action="{{ route('verification.send') }}">
    @csrf
</form>

<form method="post" action="{{ route('profile.update') }}" class="space-y-4">
    @csrf
    @method('patch')

    <x-form.field label="Name" name="name" required>
        <x-form.input name="name" :value="$user->name" required autocomplete="name" />
    </x-form.field>

    <x-form.field label="Email" name="email" required>
        <x-form.input name="email" type="email" :value="$user->email" required autocomplete="username" />
    </x-form.field>

    @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
        <p class="text-sm text-ink-500">
            Your email address is unverified.

            <button form="send-verification" class="font-medium text-brand-700 underline">
                Re-send the verification email
            </button>
        </p>

        @if (session('status') === 'verification-link-sent')
            <p class="text-sm font-medium text-positive-600">
                A new verification link has been sent.
            </p>
        @endif
    @endif

    <div class="flex items-center gap-3 pt-1">
        <x-button variant="primary">Save</x-button>

        @if (session('status') === 'profile-updated')
            <p
                x-data="{ show: true }"
                x-show="show"
                x-transition
                x-init="setTimeout(() => show = false, 2500)"
                class="text-sm font-medium text-positive-600"
            >Saved</p>
        @endif
    </div>
</form>
