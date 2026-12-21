<?php

declare(strict_types=1);

namespace App\Domain\Goals\Repositories;

use App\Domain\Goals\DTOs\GoalData;
use App\Domain\Goals\Models\SavingsGoal;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

final class EloquentGoalRepository implements GoalRepository
{
    public function allFor(User $user): Collection
    {
        return $user->savingsGoals()->with('contributions')->soonestFirst()->get();
    }

    public function create(User $user, GoalData $data): SavingsGoal
    {
        $goal = $user->savingsGoals()->create($data->toAttributes());

        return $goal->load('contributions');
    }

    public function addContribution(SavingsGoal $goal, float $amount, NepaliDate $date): SavingsGoal
    {
        $goal->contributions()->create([
            'amount' => $amount,
            'nepali_date' => $date->toStorageString(),
            'english_date' => $date->toAd()->format('Y-m-d'),
        ]);

        return $goal->load('contributions');
    }

    public function delete(SavingsGoal $goal): void
    {
        $goal->delete();
    }
}
