<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Goals\DTOs\GoalData;
use App\Domain\Goals\Models\SavingsGoal;
use App\Domain\Goals\Services\GoalService;
use App\Http\Requests\Goals\StoreGoalRequest;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class GoalController extends Controller
{
    public function __construct(private readonly GoalService $goals)
    {
    }

    public function index(Request $request): View
    {
        return view('goals.index', [
            'progress' => $this->goals->progressFor($request->user()),
            'suggestedNames' => GoalService::SUGGESTED_NAMES,
            'today' => NepaliDate::today(),
        ]);
    }

    public function store(StoreGoalRequest $request): RedirectResponse
    {
        $data = GoalData::fromRequest($request);

        $this->goals->create($request->user(), $data);

        return redirect()
            ->route('goals.index')
            ->with('status', sprintf('%s goal set.', $data->name));
    }

    public function contribute(Request $request, SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('update', $goal);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
        ], [
            'amount.required' => 'Enter how much you are setting aside.',
            'amount.gt' => 'The amount needs to be more than zero.',
        ]);

        $updated = $this->goals->contribute($goal, (float) $validated['amount']);

        return back()->with('status', $updated->isReached()
            ? sprintf('%s is fully saved for.', $goal->name)
            : sprintf(
                'Rs. %s added — Rs. %s to go.',
                number_format((float) $validated['amount']),
                number_format($updated->remaining()),
            ));
    }

    public function destroy(SavingsGoal $goal): RedirectResponse
    {
        $this->authorize('delete', $goal);

        $name = $goal->name;

        $this->goals->delete($goal);

        return redirect()
            ->route('goals.index')
            ->with('status', sprintf('%s goal removed.', $name));
    }
}
