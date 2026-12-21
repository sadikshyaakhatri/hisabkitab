<?php

declare(strict_types=1);

namespace App\Domain\Households\Services;

use App\Domain\Households\Enums\HouseholdRole;
use App\Domain\Households\Models\Household;
use App\Domain\Households\Repositories\HouseholdRepository;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * A household shares one budget and transaction ledger between its members.
 *
 * A user belongs to at most one household, so joining or creating one
 * always starts from "not currently in a household" — the routes guard
 * that, this service just carries it out.
 */
final readonly class HouseholdService
{
    private const JOIN_CODE_LENGTH = 6;

    public function __construct(private HouseholdRepository $households)
    {
    }

    public function create(User $owner, string $name): Household
    {
        $household = $this->households->create($owner, $name, $this->uniqueJoinCode());
        $this->households->addMember($household, $owner, HouseholdRole::Owner->value);

        return $household;
    }

    /** Null means no household has that code. */
    public function join(User $user, string $joinCode): ?Household
    {
        $household = $this->households->findByJoinCode(Str::upper(trim($joinCode)));

        if ($household === null) {
            return null;
        }

        $this->households->addMember($household, $user, HouseholdRole::Member->value);

        return $household;
    }

    /**
     * Leaves the household but never deletes it — the shared budget and
     * transactions already recorded stay exactly as they were, for whoever
     * is still in it.
     */
    public function leave(User $user): void
    {
        $this->households->removeMember($user);
    }

    /** @return Collection<int, User> */
    public function membersOf(Household $household): Collection
    {
        return $this->households->membersOf($household);
    }

    /**
     * Only the owner can remove someone else, and not themselves this way
     * — they leave instead, which keeps the household intact for the rest.
     */
    public function removeMember(Household $household, User $actingOwner, User $member): bool
    {
        if (! $household->isOwnedBy($actingOwner) || $member->id === $actingOwner->id) {
            return false;
        }

        if ($member->household_id !== $household->id) {
            return false;
        }

        $this->households->removeMember($member);

        return true;
    }

    private function uniqueJoinCode(): string
    {
        do {
            $code = Str::upper(Str::random(self::JOIN_CODE_LENGTH));
        } while ($this->households->findByJoinCode($code) !== null);

        return $code;
    }
}
