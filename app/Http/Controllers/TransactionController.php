<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\DTOs\TransactionFilters;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Models\Transaction;
use App\Domain\Transactions\Services\TransactionService;
use App\Http\Requests\Transactions\UpdateTransactionRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

final class TransactionController extends Controller
{
    public function __construct(private readonly TransactionService $transactions)
    {
    }

    public function index(Request $request): View
    {
        $filters = TransactionFilters::fromRequest($request);

        return view('transactions.index', [
            'transactions' => $this->transactions->list($request->user(), $filters),
            'filters' => $filters,
            'today' => NepaliDate::today(),
        ]);
    }

    public function edit(Transaction $transaction): View
    {
        $this->authorize('update', $transaction);

        return view('transactions.edit', [
            'transaction' => $transaction,
            'type' => $transaction->type,
            'categories' => TransactionCategory::forType($transaction->type),
        ]);
    }

    public function update(UpdateTransactionRequest $request, Transaction $transaction): RedirectResponse
    {
        $this->authorize('update', $transaction);

        $this->transactions->update(
            $transaction,
            TransactionData::fromRequest($request, $transaction->type),
        );

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transaction updated.');
    }

    public function destroy(Transaction $transaction): RedirectResponse
    {
        $this->authorize('delete', $transaction);

        $this->transactions->delete($transaction);

        return redirect()
            ->route('transactions.index')
            ->with('status', 'Transaction deleted.');
    }

    public function export(Request $request): Response
    {
        $rows = $this->transactions->allFor($request->user());

        $csv = "Nepali date,English date,Type,Category,Description,Amount,Payment method\n";

        foreach ($rows as $row) {
            $csv .= implode(',', [
                $row->nepali_date->toStorageString(),
                $row->english_date->format('Y-m-d'),
                $row->type->value,
                $row->category->label(),
                '"' . str_replace('"', '""', (string) $row->description) . '"',
                $row->amount,
                $row->payment_method?->label() ?? '',
            ]) . "\n";
        }

        $filename = 'hisabkitab-transactions-' . now()->format('Y-m-d') . '.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }
}
