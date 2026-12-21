<?php

declare(strict_types=1);

namespace App\Domain\Debts\Repositories;

use App\Domain\Debts\DTOs\DebtData;
use App\Domain\Debts\Models\Debt;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Support\Collection;

final class EloquentDebtRepository implements DebtRepository
{
    public function allFor(User $user): Collection
    {
        return $user->debts()->with('repayments')->latestFirst()->get();
    }

    public function create(User $user, DebtData $data): Debt
    {
        $debt = $user->debts()->create($data->toAttributes());

        return $debt->load('repayments');
    }

    public function addRepayment(Debt $debt, float $amount, NepaliDate $date): Debt
    {
        $debt->repayments()->create([
            'amount' => $amount,
            'nepali_date' => $date->toStorageString(),
            'english_date' => $date->toAd()->format('Y-m-d'),
        ]);

        return $debt->load('repayments');
    }

    public function delete(Debt $debt): void
    {
        $debt->delete();
    }
}
