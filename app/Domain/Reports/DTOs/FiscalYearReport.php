<?php

declare(strict_types=1);

namespace App\Domain\Reports\DTOs;

use App\Domain\Dashboard\DTOs\CategorySlice;
use App\Support\NepaliDate\NepaliFiscalYear;

/**
 * A whole Nepali fiscal year in one pass: Shrawan through Asar.
 *
 * @property array<int, CategorySlice> $categories
 */
final readonly class FiscalYearReport
{
    /**
     * @param  array<int, CategorySlice>  $categories
     * @param  array<int, MonthTotals>  $months
     * @param  array<int, PaymentMethodSlice>  $paymentMethods
     */
    public function __construct(
        public NepaliFiscalYear $fiscalYear,
        public float $income,
        public float $expenses,
        public array $categories,
        public array $months,
        public array $paymentMethods,
    ) {
    }

    public function balance(): float
    {
        return $this->income - $this->expenses;
    }

    public function hasActivity(): bool
    {
        return $this->income > 0.0 || $this->expenses > 0.0;
    }

    /** The busiest month's spending, used to scale the bar chart. */
    public function peakMonthSpending(): float
    {
        $peak = 0.0;

        foreach ($this->months as $month) {
            $peak = max($peak, $month->expenses);
        }

        return $peak;
    }

    public function averageMonthlySpending(): float
    {
        $active = array_filter(
            $this->months,
            static fn (MonthTotals $m): bool => $m->expenses > 0.0,
        );

        if ($active === []) {
            return 0.0;
        }

        return array_sum(array_map(
            static fn (MonthTotals $m): float => $m->expenses,
            $active,
        )) / count($active);
    }
}
