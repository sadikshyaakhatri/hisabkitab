<?php

declare(strict_types=1);

namespace App\Domain\Reports\Services;

use App\Domain\Dashboard\DTOs\CategorySlice;
use App\Domain\Reports\DTOs\FiscalYearReport;
use App\Domain\Reports\DTOs\MonthTotals;
use App\Domain\Reports\DTOs\PaymentMethodSlice;
use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliFiscalYear;

/**
 * Year-level totals, reported over Nepal's fiscal year rather than the
 * Bikram Sambat calendar year.
 */
final readonly class ReportService
{
    public function __construct(private TransactionRepository $transactions)
    {
    }

    public function fiscalYear(User $user, NepaliFiscalYear $fiscalYear): FiscalYearReport
    {
        $start = $fiscalYear->start()->toAd()->format('Y-m-d');
        $end = $fiscalYear->end()->toAd()->format('Y-m-d');

        $totals = $this->transactions->totalsByTypeBetween($user, $start, $end);

        return new FiscalYearReport(
            fiscalYear: $fiscalYear,
            income: $totals[TransactionType::Income->value] ?? 0.0,
            expenses: $totals[TransactionType::Expense->value] ?? 0.0,
            categories: $this->categories($user, $start, $end),
            months: $this->months($user, $fiscalYear),
            paymentMethods: $this->paymentMethods($user, $start, $end),
        );
    }

    /** @return array<int, CategorySlice> */
    private function categories(User $user, string $start, string $end): array
    {
        $spending = $this->transactions->spendingByCategory($user, $start, $end);
        $total = array_sum($spending);

        if ($total <= 0.0) {
            return [];
        }

        arsort($spending);

        $slices = [];

        foreach ($spending as $category => $amount) {
            $slices[] = new CategorySlice(
                category: TransactionCategory::from($category),
                amount: $amount,
                percentage: round($amount / $total * 100, 1),
            );
        }

        return $slices;
    }

    /**
     * Every month of the fiscal year in order, including the quiet ones —
     * a gap in the chart is itself worth seeing.
     *
     * @return array<int, MonthTotals>
     */
    private function months(User $user, NepaliFiscalYear $fiscalYear): array
    {
        $months = [];

        foreach ($fiscalYear->months() as $monthStart) {
            $totals = $this->transactions->totalsByTypeBetween(
                $user,
                $monthStart->toAd()->format('Y-m-d'),
                $monthStart->endOfMonth()->toAd()->format('Y-m-d'),
            );

            $months[] = new MonthTotals(
                month: $monthStart,
                income: $totals[TransactionType::Income->value] ?? 0.0,
                expenses: $totals[TransactionType::Expense->value] ?? 0.0,
            );
        }

        return $months;
    }

    /** @return array<int, PaymentMethodSlice> */
    private function paymentMethods(User $user, string $start, string $end): array
    {
        $spending = $this->transactions->spendingByPaymentMethod($user, $start, $end);
        $total = array_sum($spending);

        if ($total <= 0.0) {
            return [];
        }

        arsort($spending);

        $slices = [];

        foreach ($spending as $key => $amount) {
            $slices[] = new PaymentMethodSlice(
                method: PaymentMethod::tryFrom((string) $key),
                amount: $amount,
                percentage: round($amount / $total * 100, 1),
            );
        }

        return $slices;
    }
}
