<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Services\TransactionService;
use App\Http\Requests\Transactions\StoreExpenseRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class ExpenseController extends Controller
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    public function create(): View
    {
        return view('transactions.create', [
            'type' => TransactionType::Expense,
            'categories' => TransactionCategory::forType(TransactionType::Expense),
            'today' => NepaliDate::today(),
        ]);
    }

    public function store(StoreExpenseRequest $request): RedirectResponse
    {
        $this->transactions->record(
            $request->user(),
            TransactionData::fromRequest($request, TransactionType::Expense),
        );

        return redirect()
            ->route('dashboard')
            ->with('status', 'Expense added.');
    }
}
