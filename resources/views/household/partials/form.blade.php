@if ($household === null)
    <p class="mb-4 text-sm text-ink-500">
        Share one budget and ledger with someone — a partner, a parent, anyone
        you keep money with. Create a household, or join one with a code.
    </p>

    <div class="grid gap-5 sm:grid-cols-2">
        <form method="POST" action="{{ route('household.store') }}" class="space-y-3">
            @csrf
            <x-form.field label="Start a household" name="name" required>
                <x-form.input name="name" :value="old('name')" maxlength="80" placeholder="The Sharma house" />
            </x-form.field>
            <x-button variant="primary" size="sm">Create</x-button>
        </form>

        <form method="POST" action="{{ route('household.join') }}" class="space-y-3">
            @csrf
            <x-form.field label="Join with a code" name="join_code" required>
                <x-form.input
                    name="join_code"
                    :value="old('join_code')"
                    maxlength="8"
                    placeholder="ABC123"
                    class="uppercase tracking-widest placeholder:normal-case placeholder:tracking-normal"
                />
            </x-form.field>
            <x-button variant="secondary" size="sm">Join</x-button>
        </form>
    </div>
@else
    <div class="mb-5 flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-ink-900">{{ $household->name }}</p>
            <p class="mt-0.5 text-xs text-ink-500">
                {{ $householdMembers->count() }} {{ Str::plural('member', $householdMembers->count()) }} sharing this budget and ledger.
            </p>
        </div>

        <div class="text-right">
            <p class="text-xs text-ink-500">Invite code</p>
            <p class="chip mt-0.5 bg-lavender-100 font-mono text-sm tracking-widest text-lavender-700">
                {{ $household->join_code }}
            </p>
        </div>
    </div>

    <div class="divide-y divide-cream-100">
        @foreach ($householdMembers as $member)
            <div class="ledger-row items-center justify-between !px-0">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control bg-cream-200 text-xs font-bold text-ink-600">
                        {{ Str::upper(Str::substr($member->name, 0, 1)) }}
                    </span>

                    <p class="text-sm font-medium text-ink-800">
                        {{ $member->name }}
                        @if ($member->id === $user->id)
                            <span class="text-ink-400">(you)</span>
                        @endif
                    </p>
                </div>

                <div class="flex items-center gap-2">
                    <span class="chip bg-cream-200 text-ink-600">
                        {{ $member->household_role === 'owner' ? 'Owner' : 'Member' }}
                    </span>

                    @if ($user->isHouseholdOwner() && $member->id !== $user->id)
                        <form
                            method="POST"
                            action="{{ route('household.members.destroy', $member) }}"
                            onsubmit="return confirm('Remove {{ addslashes($member->name) }} from the household?')"
                        >
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="rounded-control p-1.5 text-ink-400 transition-colors duration-150 hover:bg-blush-100 hover:text-blush-500"
                                aria-label="Remove {{ $member->name }}"
                            >
                                <x-icon name="x" size="xs" />
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <form
        method="POST"
        action="{{ route('household.leave') }}"
        class="mt-4"
        onsubmit="return confirm('Leave {{ addslashes($household->name) }}? Your budget and ledger go back to just yours.')"
    >
        @csrf
        <x-button variant="ghost" size="sm" type="submit">Leave household</x-button>
    </form>
@endif
