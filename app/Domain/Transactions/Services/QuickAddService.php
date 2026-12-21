<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Services;

use App\Domain\Recurring\Repositories\RecurringRuleRepository;
use App\Domain\Transactions\DTOs\QuickAddShortcutData;
use App\Domain\Transactions\DTOs\QuickAddSuggestion;
use App\Domain\Transactions\DTOs\TransactionData;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Domain\Transactions\Models\Transaction;
use App\Domain\Transactions\Repositories\QuickAddShortcutRepository;
use App\Domain\Transactions\Repositories\TransactionRepository;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;

/**
 * One-tap shortcuts for the small spends people make over and over.
 *
 * The row is assembled in three passes: the user's own pinned shortcuts
 * first, then the spends they record most often, then a starter set so a new
 * account has something useful on day one. Anything the user hid, or that a
 * recurring rule already covers, is left out.
 */
final readonly class QuickAddService
{
    /** Most chips to show at once, pinned ones included. */
    public const MAX_SUGGESTIONS = 6;

    /** How far back to look when working out what someone spends on often. */
    private const LOOKBACK_DAYS = 90;

    public function __construct(
        private TransactionRepository $transactions,
        private QuickAddShortcutRepository $shortcuts,
        private RecurringRuleRepository $recurringRules,
    ) {
    }

    /** @return array<int, QuickAddSuggestion> */
    public function suggestionsFor(User $user): array
    {
        $pinned = $this->shortcuts->pinnedFor($user)
            ->map(static fn (QuickAddShortcut $s): QuickAddSuggestion => QuickAddSuggestion::fromShortcut($s))
            ->all();

        if (count($pinned) >= self::MAX_SUGGESTIONS) {
            return array_slice($pinned, 0, self::MAX_SUGGESTIONS);
        }

        $excluded = array_merge(
            $this->excludedKeys($user),
            array_map(static fn (QuickAddSuggestion $s): string => $s->key(), $pinned),
        );

        $rest = array_merge(
            $this->learnedFor($user, $excluded),
            $this->starters(),
        );

        // Starters can repeat something already learned, so filter once more.
        $seen = $excluded;
        $filled = [];

        foreach ($rest as $suggestion) {
            if (in_array($suggestion->key(), $seen, true)) {
                continue;
            }

            $seen[] = $suggestion->key();
            $filled[] = $suggestion;
        }

        return array_slice(array_merge($pinned, $filled), 0, self::MAX_SUGGESTIONS);
    }

    /**
     * What the dashboard row would learn on its own, for the manage screen —
     * pinned entries excluded, since those are listed separately.
     *
     * @return array<int, QuickAddSuggestion>
     */
    public function learnedFor(User $user, array $excluded = []): array
    {
        $learned = $this->transactions->frequentExpenses(
            $user,
            NepaliDate::today()->toAd()->modify('-' . self::LOOKBACK_DAYS . ' days')->format('Y-m-d'),
            self::MAX_SUGGESTIONS * 2,
        );

        // Called without a list, this is the manage screen asking what is
        // still unclaimed — so anything already pinned drops out too.
        if ($excluded === []) {
            $excluded = array_merge(
                $this->excludedKeys($user),
                $this->shortcuts->pinnedFor($user)
                    ->map(static fn (QuickAddShortcut $s): string => $s->category->value . ':' . (float) $s->amount)
                    ->all(),
            );
        }

        return array_values(array_filter(
            $learned,
            static fn (QuickAddSuggestion $s): bool => ! in_array($s->key(), $excluded, true),
        ));
    }

    public function record(User $user, QuickAddSuggestion $suggestion): Transaction
    {
        return $this->transactions->create($user, new TransactionData(
            type: TransactionType::Expense,
            amount: $suggestion->amount,
            category: $suggestion->category,
            nepaliDate: NepaliDate::today(),
            description: $suggestion->description,
        ));
    }

    public function saveShortcut(User $user, QuickAddShortcutData $data): QuickAddShortcut
    {
        return $this->shortcuts->save($user, $data);
    }

    public function updateShortcut(QuickAddShortcut $shortcut, QuickAddShortcutData $data): QuickAddShortcut
    {
        return $this->shortcuts->update($shortcut, $data);
    }

    public function moveShortcut(QuickAddShortcut $shortcut, int $direction): void
    {
        $this->shortcuts->move($shortcut, $direction);
    }

    public function deleteShortcut(QuickAddShortcut $shortcut): void
    {
        $this->shortcuts->delete($shortcut);
    }

    /** @return \Illuminate\Support\Collection<int, QuickAddShortcut> */
    public function pinnedFor(User $user): \Illuminate\Support\Collection
    {
        return $this->shortcuts->pinnedFor($user);
    }

    /** @return \Illuminate\Support\Collection<int, QuickAddShortcut> */
    public function hiddenFor(User $user): \Illuminate\Support\Collection
    {
        return $this->shortcuts->hiddenFor($user);
    }

    /**
     * Category/amount pairs that should never be suggested: the ones the user
     * hid, and the ones a recurring rule already handles.
     *
     * @return array<int, string>
     */
    private function excludedKeys(User $user): array
    {
        $hidden = $this->shortcuts->hiddenFor($user)
            ->map(static fn (QuickAddShortcut $s): string => $s->category->value . ':' . (float) $s->amount)
            ->all();

        $recurring = $this->recurringRules->activeFor($user)
            ->map(static fn ($rule): string => $rule->category->value . ':' . (float) $rule->amount)
            ->all();

        return array_values(array_unique(array_merge($hidden, $recurring)));
    }

    /**
     * Everyday Nepali spends, used to fill out the row until the user's own
     * habits take over.
     *
     * @return array<int, QuickAddSuggestion>
     */
    private function starters(): array
    {
        return [
            new QuickAddSuggestion(TransactionCategory::Coffee, 30.0, 'Chiya'),
            new QuickAddSuggestion(TransactionCategory::Transportation, 25.0, 'Tempo'),
            new QuickAddSuggestion(TransactionCategory::Food, 100.0, 'Khaja'),
            new QuickAddSuggestion(TransactionCategory::Food, 250.0, 'Lunch'),
            new QuickAddSuggestion(TransactionCategory::Transportation, 50.0, 'Bus'),
        ];
    }
}
