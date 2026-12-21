<p class="mb-4 text-sm text-ink-500">
    Use a long, random password to keep your account secure.
</p>

<form method="post" action="{{ route('password.update') }}" class="space-y-4">
    @csrf
    @method('put')

    <x-form.field label="Current password" name="current_password" required>
        <input
            type="password"
            name="current_password"
            id="current_password"
            autocomplete="current-password"
            class="field-input"
        >

        @error('current_password', 'updatePassword')
            <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-negative-600">
                <x-icon name="circle-alert" size="xs" />
                {{ $message }}
            </p>
        @enderror
    </x-form.field>

    <x-form.field label="New password" name="password" required>
        <input
            type="password"
            name="password"
            id="password"
            autocomplete="new-password"
            class="field-input"
        >

        @error('password', 'updatePassword')
            <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-negative-600">
                <x-icon name="circle-alert" size="xs" />
                {{ $message }}
            </p>
        @enderror
    </x-form.field>

    <x-form.field label="Confirm new password" name="password_confirmation" required>
        <input
            type="password"
            name="password_confirmation"
            id="password_confirmation"
            autocomplete="new-password"
            class="field-input"
        >
    </x-form.field>

    <div class="flex items-center gap-3 pt-1">
        <x-button variant="primary">Save</x-button>

        @if (session('status') === 'password-updated')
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
