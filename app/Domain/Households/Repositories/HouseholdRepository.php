<?php

declare(strict_types=1);

namespace App\Domain\Households\Repositories;

use App\Domain\Households\Models\Household;
use App\Models\User;
use Illuminate\Support\Collection;

interface HouseholdRepository
{
    public function create(User $owner, string $name, string $joinCode): Household;

    public function findByJoinCode(string $joinCode): ?Household;

    /** @return Collection<int, User> Everyone currently in the household. */
    public function membersOf(Household $household): Collection;

    public function addMember(Household $household, User $user, string $role): void;

    /** Detaches a user from whichever household they're in, if any. */
    public function removeMember(User $user): void;
}
