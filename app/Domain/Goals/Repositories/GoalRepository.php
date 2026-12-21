<?php

declare(strict_types=1);

namespace App\Domain\Goals\Repositories;

use App\Domain\Goals\DTOs\GoalData;
use App\Domain\Goals\Models\SavingsGoal;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

interface GoalRepository
{
    /** @return Collection<int, SavingsGoal> */
    public function allFor(User $user): Collection;

    public function create(User $user, GoalData $data): SavingsGoal;

    public function addContribution(SavingsGoal $goal, float $amount, NepaliDate $date): SavingsGoal;

    public function delete(SavingsGoal $goal): void;
}
