<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Budgets\Services\BudgetService;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Http\Requests\Budgets\StoreBudgetRequest;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateConverter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class BudgetController extends Controller
{
    public function __construct(private readonly BudgetService $budgets)
    {
    }

    public function index(Request $request): View
    {
        $today = NepaliDate::today();
        $year = $this->resolveYear($request, $today);
        $month = $this->resolveMonth($request, $today);

        $user = $request->user();

        return view('budgets.index', [
            'year' => $year,
            'month' => $month,
            'monthLabel' => (new NepaliDate($year, $month, 1))->toNepaliMonthYear(),
            'overallBudget' => $this->budgets->overallFor($user, $year, $month),
            'overallProgress' => $this->budgets->overallProgress($user, $year, $month),
            'categoryProgress' => $this->budgets->categoryProgress($user, $year, $month),
            'categories' => TransactionCategory::forType(TransactionType::Expense),
            'today' => $today,
        ]);
    }

    public function store(StoreBudgetRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $year = (int) $validated['year'];
        $month = (int) $validated['month'];
        $amount = (float) $validated['amount'];
        $category = TransactionCategory::tryFrom((string) ($validated['category'] ?? ''));

        if ($category === null) {
            $this->budgets->setOverall($request->user(), $year, $month, $amount);
            $status = 'Monthly budget saved 🌸';
        } elseif ($amount <= 0.0) {
            $this->budgets->removeForCategory($request->user(), $year, $month, $category);
            $status = 'Category budget removed';
        } else {
            $this->budgets->setForCategory($request->user(), $year, $month, $category, $amount);
            $status = 'Category budget saved ✨';
        }

        return redirect()
            ->route('budgets.index', ['year' => $year, 'month' => $month])
            ->with('status', $status);
    }

    private function resolveYear(Request $request, NepaliDate $today): int
    {
        $year = (int) $request->query('year', (string) $today->year);

        return $year >= NepaliDateConverter::minYear() && $year <= NepaliDateConverter::maxYear()
            ? $year
            : $today->year;
    }

    private function resolveMonth(Request $request, NepaliDate $today): int
    {
        $month = (int) $request->query('month', (string) $today->month);

        return $month >= 1 && $month <= 12 ? $month : $today->month;
    }
}
