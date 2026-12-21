<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Transactions\DTOs\QuickAddShortcutData;
use App\Domain\Transactions\DTOs\QuickAddSuggestion;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Domain\Transactions\Services\QuickAddService;
use App\Http\Requests\Transactions\QuickAddRequest;
use App\Http\Requests\Transactions\QuickAddShortcutRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class QuickAddController extends Controller
{
    public function __construct(private readonly QuickAddService $quickAdd)
    {
    }

    /** The manage screen: pinned shortcuts, learned suggestions, hidden ones. */
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('quick-add.index', [
            'pinned' => $this->quickAdd->pinnedFor($user),
            'learned' => $this->quickAdd->learnedFor($user),
            'hidden' => $this->quickAdd->hiddenFor($user),
            'categories' => TransactionCategory::forType(TransactionType::Expense),
            'maxChips' => QuickAddService::MAX_SUGGESTIONS,
        ]);
    }

    /** One tap on the dashboard: record the spend against today. */
    public function record(QuickAddRequest $request): RedirectResponse
    {
        $suggestion = new QuickAddSuggestion(
            category: $request->category(),
            amount: $request->amount(),
            description: $request->description(),
        );

        $this->quickAdd->record($request->user(), $suggestion);

        return back()->with('status', sprintf(
            '%s Rs. %s added.',
            $suggestion->label(),
            number_format($suggestion->amount),
        ));
    }

    /** Pins a new or suggested shortcut, or hides one, depending on the payload. */
    public function store(QuickAddShortcutRequest $request): RedirectResponse
    {
        $data = QuickAddShortcutData::fromRequest($request);

        $shortcut = $this->quickAdd->saveShortcut($request->user(), $data);

        return back()->with('status', $data->isHidden
            ? sprintf('%s hidden from quick add.', $shortcut->displayLabel())
            : sprintf('%s pinned to quick add.', $shortcut->displayLabel()));
    }

    public function update(QuickAddShortcutRequest $request, QuickAddShortcut $shortcut): RedirectResponse
    {
        $this->authorize('update', $shortcut);

        $updated = $this->quickAdd->updateShortcut($shortcut, QuickAddShortcutData::fromRequest($request));

        return back()->with('status', sprintf('%s updated.', $updated->displayLabel()));
    }

    public function move(Request $request, QuickAddShortcut $shortcut): RedirectResponse
    {
        $this->authorize('update', $shortcut);

        $direction = $request->input('direction') === 'up' ? -1 : 1;

        $this->quickAdd->moveShortcut($shortcut, $direction);

        return back();
    }

    public function destroy(QuickAddShortcut $shortcut): RedirectResponse
    {
        $this->authorize('delete', $shortcut);

        $label = $shortcut->displayLabel();

        $this->quickAdd->deleteShortcut($shortcut);

        return back()->with('status', sprintf('%s removed from quick add.', $label));
    }
}
