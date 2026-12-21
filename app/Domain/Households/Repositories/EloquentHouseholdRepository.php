<?php

declare(strict_types=1);

namespace App\Domain\Households\Repositories;

use App\Domain\Households\Models\Household;
use App\Models\User;
use Illuminate\Support\Collection;

final class EloquentHouseholdRepository implements HouseholdRepository
{
    public function create(User $owner, string $name, string $joinCode): Household
    {
        return Household::create([
            'name' => $name,
            'owner_id' => $owner->id,
            'join_code' => $joinCode,
        ]);
    }

    public function findByJoinCode(string $joinCode): ?Household
    {
        return Household::where('join_code', $joinCode)->first();
    }

    public function membersOf(Household $household): Collection
    {
        return $household->members()->orderBy('name')->get();
    }

    public function addMember(Household $household, User $user, string $role): void
    {
        $user->household_id = $household->id;
        $user->household_role = $role;
        $user->save();
    }

    public function removeMember(User $user): void
    {
        $user->household_id = null;
        $user->household_role = null;
        $user->save();
    }
}
