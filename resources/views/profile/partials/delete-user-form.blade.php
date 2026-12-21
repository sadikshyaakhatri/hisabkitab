{{-- Reopens itself when the password was wrong, so the error is visible. --}}
<div x-data="{ open: {{ $errors->userDeletion->isNotEmpty() ? 'true' : 'false' }} }">
    <p class="mb-4 text-sm text-ink-500">
        Deleting your account permanently removes every transaction and budget.
        Please save anything you want to keep first.
    </p>

    <x-button type="button" variant="danger" x-on:click="open = true">
        Delete account
    </x-button>

    <x-modal title="Delete your account?" icon="circle-alert">
        <p class="mb-5 text-sm text-ink-500">
            This erases all your data — transactions, budgets, everything.
            Enter your password to confirm.
        </p>

        <form method="post" action="{{ route('profile.destroy') }}" class="space-y-4">
            @csrf
            @method('delete')

            <div>
                <label class="field-label sr-only" for="delete_password">Password</label>

                <input
                    type="password"
                    name="password"
                    id="delete_password"
                    placeholder="Your password"
                    class="field-input"
                >

                @error('password', 'userDeletion')
                    <p class="mt-1.5 flex items-center gap-1.5 text-xs font-medium text-negative-600">
                        <x-icon name="circle-alert" size="xs" />
                        {{ $message }}
                    </p>
                @enderror
            </div>

            <div class="flex justify-end gap-2">
                <x-button type="button" variant="secondary" size="sm" x-on:click="open = false">
                    Cancel
                </x-button>

                <x-button variant="danger" size="sm">Delete account</x-button>
            </div>
        </form>
    </x-modal>
</div>
