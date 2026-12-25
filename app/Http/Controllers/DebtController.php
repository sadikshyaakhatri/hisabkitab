<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Debts\DTOs\DebtData;
use App\Domain\Debts\Enums\DebtDirection;
use App\Domain\Debts\Models\Debt;
use App\Domain\Debts\Services\DebtService;
use App\Http\Requests\Debts\StoreDebtRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class DebtController extends Controller
{
    public function __construct(private readonly DebtService $debts)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        return view('debts.index', [
            'open' => $this->debts->openFor($user),
            'settled' => $this->debts->settledFor($user),
            'summary' => $this->debts->summaryFor($user),
            'directions' => DebtDirection::all(),
            'today' => NepaliDate::today(),
        ]);
    }

    public function store(StoreDebtRequest $request): RedirectResponse
    {
        $data = DebtData::fromRequest($request);

        $this->debts->record($request->user(), $data);

        return redirect()
            ->route('debts.index')
            ->with('status', sprintf(
                '%s Rs. %s %s %s.',
                $data->direction === DebtDirection::Lent ? 'Lent' : 'Borrowed',
                number_format($data->amount),
                $data->direction === DebtDirection::Lent ? 'to' : 'from',
                $data->person,
            ));
    }

    public function repay(Request $request, Debt $debt): RedirectResponse
    {
        $this->authorize('update', $debt);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
        ], [
            'amount.required' => 'Enter how much was repaid.',
            'amount.gt' => 'The repayment needs to be more than zero.',
        ]);

        $updated = $this->debts->addRepayment($debt, (float) $validated['amount']);

        return back()->with('status', $updated->isSettled()
            ? sprintf('%s is all settled.', $debt->person)
            : sprintf(
                'Rs. %s recorded — Rs. %s still outstanding.',
                number_format((float) $validated['amount']),
                number_format($updated->outstanding()),
            ));
    }

    public function settle(Debt $debt): RedirectResponse
    {
        $this->authorize('update', $debt);

        $this->debts->settleInFull($debt);

        return back()->with('status', sprintf('%s is all settled.', $debt->person));
    }

    public function destroy(Debt $debt): RedirectResponse
    {
        $this->authorize('delete', $debt);

        $person = $debt->person;

        $this->debts->delete($debt);

        return redirect()
            ->route('debts.index')
            ->with('status', sprintf('Record for %s removed.', $person));
    }
}
