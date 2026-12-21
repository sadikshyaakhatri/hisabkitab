<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Services\TransactionService;
use App\Http\Requests\Transactions\StoreIncomeRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

final class IncomeController extends Controller
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    public function create(): View
    {
        return view('transactions.create', [
            'type' => TransactionType::Income,
            'categories' => TransactionCategory::forType(TransactionType::Income),
            'today' => NepaliDate::today(),
        ]);
    }

    public function store(StoreIncomeRequest $request): RedirectResponse
    {
        $this->transactions->record(
            $request->user(),
            TransactionData::fromRequest($request, TransactionType::Income),
        );

        return redirect()
            ->route('dashboard')
            ->with('status', 'Income added.');
    }
}
