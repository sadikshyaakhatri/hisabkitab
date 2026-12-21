# 12. Testing

## Strategy

| Level | Location | Database | Focus |
| --- | --- | --- | --- |
| **Unit** | `tests/Unit` | none | Pure logic: BS ↔ AD conversion, formatting, calendar validity |
| **Feature** | `tests/Feature` | SQLite **in-memory**, `RefreshDatabase` | Full HTTP requests through routing, middleware, validation, policies, services and views; plus direct service calls for computed figures |

Test environment (`phpunit.xml`): `DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`, `SESSION_DRIVER=array`, `CACHE_STORE=array`, `QUEUE_CONNECTION=sync`, `MAIL_MAILER=array`, `BCRYPT_ROUNDS=4` (fast hashing).

Factories: `UserFactory`, `TransactionFactory` (with `income()`, `expense()`, `on(NepaliDate)` states), `BudgetFactory` (with `forCategory()`).

## Running tests

```bash
php artisan test                         # all suites
composer test                            # clears config cache, then runs tests
php artisan test --testsuite=Unit
php artisan test --filter=TransactionTest
php artisan test --filter=test_it_rejects_a_nepali_date_that_does_not_exist
php artisan test --coverage              # needs Xdebug or PCOV (not installed in the dev environment)
```

## Current results

Last run: **2026-12-21**, PHP 8.5.1, Laravel 13.33.0.

| Tests | Passed | Failed | Assertions | Duration |
| --- | --- | --- | --- | --- |
| 67 | 66 | **1** | 530 | ≈ 10.6 s |

**Failing test:** `Tests\Feature\DashboardTest::test_it_shows_empty_states_for_a_new_account`. It asserts that the dashboard contains the text *"Your diary is empty"*, which the current `dashboard.blade.php` no longer renders. The service-level assertions in the same test pass. **The test is stale, not the behaviour.** Fix it by updating the expected string to the current empty-state copy.

**Coverage:** not measured. No coverage driver (Xdebug or PCOV) is installed. Until one is, describe coverage by feature, as below, instead of quoting a percentage.

## What is covered

| File | Tests | Covers |
| --- | --- | --- |
| `Unit/NepaliDateTest.php` | AD→BS and BS→AD with a data provider; **round trip over a full BS year**; Devanagari dates and amounts; month lengths; rejects a day past month end, a year out of range, malformed strings; `endOfMonth()` | Calendar correctness |
| `Feature/TransactionTest.php` | Records an expense and **stores both dates** (`2083-06-07` ↔ `2026-09-23`); records income; rejects an income category on an expense; rejects zero/negative amounts; rejects non-existent BS dates; update recalculates `english_date`; delete; filter by type + category + BS month; **cannot view/update/delete another user's transaction (403)**; listing shows only own rows; guests redirected to `/login` | Ledger + authorisation |
| `Feature/BudgetTest.php` | Set and update the overall budget; set and remove a category budget; reject income-category budgets; progress counts only spending inside the BS month; overspending reported while the bar is capped at 100 %; budgets scoped to their owner | Budgets |
| `Feature/DashboardTest.php` | Income/expense/balance totals; breakdown percentages; empty state for a new account; ignores other users; shows today's Nepali date | Dashboard |
| `Feature/ProfileTest.php` | Profile page, update, email verification reset only on change, account deletion, password required to delete | Breeze |
| `Feature/Auth/*` | Registration, login/logout and invalid password, email verification, password confirmation, reset, password update | Breeze |

### Example: verifying that both dates are stored

```php
public function test_it_records_an_expense_and_stores_both_dates(): void
{
    $user = User::factory()->create();

    $this->actingAs($user)->post('/expenses', [
        'amount' => 450, 'category' => 'food',
        'nepali_date' => '2083-06-07', 'description' => 'Momo with friends',
    ])->assertRedirect(route('dashboard'));

    $transaction = $user->transactions()->sole();
    $this->assertSame('2083-06-07', $transaction->nepali_date->toStorageString());
    $this->assertSame('2026-09-23', $transaction->english_date->format('Y-m-d'));
}
```

## Gaps (no tests yet)

The modules added on 2026-09-24 have **no automated tests**:

| Module | Behaviour worth testing |
| --- | --- |
| Recurring | Due only once its day arrives; day 32 clamps in shorter months; **confirm is idempotent within a month**; skip hides it for the month only; deleting a rule keeps its transactions |
| Quick add | Pinned → learned → starters ordering; hidden and recurring-covered pairs excluded; pin ↔ hide flips one row; `move` keeps positions contiguous |
| Debts | Repayment capped at outstanding; settle-in-full; summary totals; policy (403 for another user) |
| Goals | `perMonth()` arithmetic; missed and reached states; policy |
| Households | Create/join/leave; cannot join while in one; join code case-insensitive; shared ledger and budget visibility; owner-only removal; **budget upsert does not duplicate between members**; deleting the owner detaches members |
| Reports | Fiscal-year boundaries (Shrawan 1 → end of Asar); empty months included; "Not recorded" payment method |
| Encouragement | Streak with one forgiven gap, "at risk" state, break after two gaps; last-month win only when under budget |
| Export | CSV headers, escaping, visibility |
| Multi-driver | The suite runs only on SQLite; nothing exercises MySQL or SQL Server behaviour (FK actions, `HAVING`) |

These are the first items in [Future Improvements](16-future-improvements.md#testing).
