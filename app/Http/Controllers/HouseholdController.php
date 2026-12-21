<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Households\Services\HouseholdService;
use App\Http\Requests\Households\CreateHouseholdRequest;
use App\Http\Requests\Households\JoinHouseholdRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class HouseholdController extends Controller
{
    public function __construct(private readonly HouseholdService $households)
    {
    }

    public function index(Request $request): View
    {
        $user = $request->user();
        $household = $user->household;

        return view('household.index', [
            'user' => $user,
            'household' => $household,
            'householdMembers' => $household !== null ? $this->households->membersOf($household) : null,
        ]);
    }

    public function store(CreateHouseholdRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $household = $this->households->create($request->user(), (string) $validated['name']);

        return redirect()
            ->route('household.index')
            ->with('status', "Household \"{$household->name}\" created. Share the code below to invite someone in.");
    }

    public function join(JoinHouseholdRequest $request): RedirectResponse
    {
        /** @var array<string, mixed> $validated */
        $validated = $request->validated();

        $household = $this->households->join($request->user(), (string) $validated['join_code']);

        if ($household === null) {
            return redirect()
                ->route('household.index')
                ->withInput()
                ->withErrors(['join_code' => 'No household uses that code. Double-check it and try again.']);
        }

        return redirect()
            ->route('household.index')
            ->with('status', "You're in \"{$household->name}\" now — its budget and ledger are shared with you.");
    }

    public function leave(Request $request): RedirectResponse
    {
        $this->households->leave($request->user());

        return redirect()
            ->route('household.index')
            ->with('status', 'You left the household. Your own budget and ledger are back to just yours.');
    }

    public function removeMember(Request $request, User $member): RedirectResponse
    {
        $user = $request->user();
        $household = $user->household;

        abort_if($household === null, 404);

        $removed = $this->households->removeMember($household, $user, $member);

        abort_unless($removed, 403);

        return redirect()
            ->route('household.index')
            ->with('status', "{$member->firstName()} was removed from the household.");
    }
}
