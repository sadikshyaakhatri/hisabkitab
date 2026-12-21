<?php

declare(strict_types=1);

namespace App\Domain\Debts\Repositories;

use App\Domain\Debts\DTOs\DebtData;
use App\Domain\Debts\Models\Debt;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

interface DebtRepository
{
    /** @return Collection<int, Debt> */
    public function allFor(User $user): Collection;

    public function create(User $user, DebtData $data): Debt;

    public function addRepayment(Debt $debt, float $amount, NepaliDate $date): Debt;

    public function delete(Debt $debt): void;
}
