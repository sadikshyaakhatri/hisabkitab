<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Recurring\DTOs\RecurringRuleData;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Recurring\Services\RecurringService;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Http\Requests\Recurring\StoreRecurringRuleRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RecurringController extends Controller
{
    public function __construct(private readonly RecurringService $recurring)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('recurring.index', [
            'rules' => $this->recurring->listFor($user),
            'due' => $this->recurring->dueFor($user),
            'today' => NepaliDate::today(),
            'incomeCategories' => TransactionCategory::forType(TransactionType::Income),
            'expenseCategories' => TransactionCategory::forType(TransactionType::Expense),
            'monthlyIncome' => $this->recurring->monthlyTotal($user, TransactionType::Income),
            'monthlyExpenses' => $this->recurring->monthlyTotal($user, TransactionType::Expense),
        ]);
    }

    public function store(StoreRecurringRuleRequest $request): RedirectResponse
    {
        $this->recurring->create($request->user(), RecurringRuleData::fromRequest($request));

        return redirect()
            ->route('recurring.index')
            ->with('status', 'Recurring item saved.');
    }

    public function confirm(Request $request, RecurringRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        $transaction = $this->recurring->confirm($request->user(), $rule);

        return back()->with('status', sprintf(
            '%s Rs. %s recorded.',
            $rule->label(),
            number_format((float) $transaction->amount),
        ));
    }

    public function skip(RecurringRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        $this->recurring->skipThisMonth($rule);

        return back()->with('status', sprintf('%s skipped this month.', $rule->label()));
    }

    public function toggle(RecurringRule $rule): RedirectResponse
    {
        $this->authorize('update', $rule);

        $updated = $this->recurring->toggle($rule);

        return back()->with('status', sprintf(
            '%s %s.',
            $updated->label(),
            $updated->is_active ? 'resumed' : 'paused',
        ));
    }

    public function destroy(RecurringRule $rule): RedirectResponse
    {
        $this->authorize('delete', $rule);

        $this->recurring->delete($rule);

        return redirect()
            ->route('recurring.index')
            ->with('status', 'Recurring item removed.');
    }
}
