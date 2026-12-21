# 15. Engineering Decisions and Technical Challenges

Each decision below is visible in the code, and most are explained in comments next to the implementation (linked). The "alternative" column gives the main option that was not taken.

## Architectural decisions

### ADR-1: Store both a BS date and an AD date on every dated row

| | |
| --- | --- |
| **Context** | Users think and enter dates in Bikram Sambat. Databases sort, index and range-filter Gregorian `DATE`s. BS month lengths are irregular (29–32 days) and fixed by decree, so SQL cannot do BS arithmetic. |
| **Decision** | `nepali_date VARCHAR(10)` for display + `english_date DATE` for every query. Both are written from one `NepaliDate` object in the DTO (`TransactionData::toAttributes()`). |
| **Alternative** | Store only AD and convert on display. Every "this BS month" query would still need BS→AD boundary conversion (which the app does anyway), and the stored row would no longer show what the user entered. Store only BS: no indexed range queries. |
| **Trade-off** | Slight denormalisation. The two columns could drift if something writes one without the other. This is mitigated by having a single write path per model (DTO `toAttributes()` / repository) and by recalculating `english_date` on update (covered by a test). |

### ADR-2: In-house BS converter based on a day count from one epoch

| | |
| --- | --- |
| **Decision** | `NepaliDateConverter` pre-computes cumulative day tables and maps to and from a day count since BS 2000-01-01 = AD 1943-04-14. Gregorian maths is delegated to `DateTimeImmutable` in UTC. The same table is shipped to the browser so the date picker gives an instant AD preview. |
| **Alternative** | A third-party package. Converters vary in range and epoch, and the conversion is the app's correctness core. |
| **Evidence** | `tests/Unit/NepaliDateTest.php`, including a full-year round trip. |
| **Trade-off** | The range ends at BS 2090 (AD 2034). The table must be extended when official calendars are published. |

### ADR-3: Domain modules with services and repository interfaces

| | |
| --- | --- |
| **Decision** | `app/Domain/<Module>/{Models,DTOs,Enums,Repositories,Services}`; controllers are thin; repositories are bound in `DomainServiceProvider`. |
| **Why** | The household **visibility rule** (`scopeVisibleTo`) must apply to every ledger and budget query. Putting all queries behind one repository per aggregate makes it hard to forget. Services can also be called directly in tests (`DashboardTest` does this). |
| **Alternative** | Laravel's default "fat model / controller" layout. Simpler for small apps, but the rules would be spread across controllers. |
| **Trade-off** | More files. Each repository currently has exactly one implementation, so the interface mainly provides separation and testability; it is not swapped at runtime. |

### ADR-4: Debts and goals are not transactions

| | |
| --- | --- |
| **Decision** | Separate `debts` / `debt_repayments` and `savings_goals` / `savings_contributions` tables. ([migration comment](../database/migrations/2026_09_24_000003_create_debts_table.php)) |
| **Why** | Lending Rs 2,000 is not spending, and being repaid is not income. Folding them into the ledger would distort totals, budgets, charts and the safe-to-spend figure. |
| **Trade-off** | Cash movement from a loan is not reflected in the balance. That is intentional: the app reports spending behaviour, not account balances. |

### ADR-5: Derived state instead of stored flags

"Settled" (debts), "reached" (goals), streaks, last-month wins and "due" recurring rules are **computed from records** and never stored. Comments in [`Debt::isSettled()`](../app/Domain/Debts/Models/Debt.php) and [`EncouragementService`](../app/Domain/Dashboard/Services/EncouragementService.php) explain that there is "no separate state to drift out of step with the ledger".
**Trade-off:** more computation per request (eager-loaded repayments and contributions; a 400-day date scan for the streak), which is acceptable at personal-finance data volumes.

### ADR-6: Recurring rules suggest; the user confirms

| | |
| --- | --- |
| **Decision** | Rules become *due* and must be confirmed or skipped. Nothing is auto-posted. ([`RecurringService`](../app/Domain/Recurring/Services/RecurringService.php)) |
| **Why** | The ledger should say what *happened*. Salary can be late, and rent can change. |
| **Alternative** | A scheduled job that posts transactions automatically. It needs a scheduler and worker, and creates entries the user has to correct. |
| **Bonus** | No scheduler or queue is needed in production. |

### ADR-7: One household per user, as a column on `users`

| | |
| --- | --- |
| **Decision** | `users.household_id` + `household_role` instead of a membership pivot. ([migration comment](../database/migrations/2026_09_24_000007_create_households_table.php)) |
| **Why** | "My partner and I share one budget" is the use case, and one column keeps every visibility check a single `WHERE`. |
| **Trade-off** | A user cannot be in two households. Moving to a pivot would be a schema change plus a change to `scopeVisibleTo`. |
| **Snapshot semantics** | `transactions.household_id` is set at creation and never rewritten, so leaving a household does not change history. |

### ADR-8: Server-rendered Blade + Alpine instead of an SPA

See [Tech Stack](02-tech-stack.md#why-these-choices). It keeps one language, provides CSRF and sessions out of the box, and loads quickly on low-end devices. **Trade-off:** there is no API for a future mobile app.

### ADR-9: Enums carry presentation metadata

`TransactionCategory`, `PaymentMethod` and `DebtDirection` define `label()`, `icon()`, `colour()` and `iconColour()`, next to the values that validation (`Rule::enum`) and casts use. Adding a category is one edit in one file. **Trade-off:** domain enums know about UI colours. That is a pragmatic coupling for an app with one UI.

### ADR-10: Deliberately simple "safe to spend"

`budget remaining ÷ days left (including today)`. The comment in [`SafeToSpend`](../app/Domain/Dashboard/DTOs/SafeToSpend.php) gives the reason: users can check the figure in their head, and a forecast they cannot reproduce would not be trusted.

## Technical challenges and how they were solved

| # | Challenge | Solution | Where |
| --- | --- | --- | --- |
| C1 | **SQL Server rejects multiple cascade paths and FK cycles** (`users → households → users`; `users → transactions` both directly and through `households`/`recurring_rules`) | Migrations pick `NO ACTION` on `sqlsrv` and `SET NULL` elsewhere; Eloquent `deleting` hooks on `User`, `Household` and `RecurringRule` null the references themselves, so behaviour is the same on every driver | `2026_09_24_000001/7/8` migrations; model `booted()` methods |
| C2 | **SQL Server cannot reference a select alias in `HAVING`** | `havingRaw('COUNT(*) >= ?', [2])` instead of `having('uses', '>=', 2)` | `EloquentTransactionRepository::frequentExpenses()` |
| C3 | **The last day dropped from date ranges** when a driver stores `DATE` with a `00:00:00` time part and the query compares against a bare `'Y-m-d'` | Half-open ranges: `>= start AND < end + 1 day`, which also keeps the composite indexes usable | `inDateRange()` |
| C4 | **Duplicate household budgets.** Matching on `user_id` in `updateOrCreate` would create one row per editing member | Match on `household_id` only (or `user_id` + `household_id IS NULL` for personal), and write `user_id` as a "last edited by" value outside the match | `EloquentBudgetRepository::ownerAttributes()` |
| C5 | **Double-posting a recurring item** from a double-click or a resubmitted form | Look up an existing transaction for this rule in the current BS month before inserting, and return it if found | `RecurringService::confirm()` |
| C6 | **Nepali months vary from 29 to 32 days**, so "rent on the 32nd" can't exist every month | `day_of_month` 1–32, clamped with `min(day, daysInMonth)` | `RecurringRule::dateIn()` |
| C7 | **Streak UX:** a strict streak looks broken every morning and punishes one missed day | A streak ending yesterday counts as alive; one single-day gap is forgiven; "at risk" state when today and yesterday are both missing | `EncouragementService::streakFor()` |
| C8 | **Pin vs hide collisions** on the `(user_id, category, amount)` unique index | Saving a pair that already exists updates the existing row (flipping `is_hidden`) instead of inserting | `EloquentQuickAddShortcutRepository::save()` |
| C9 | **Name collision with Eloquent:** a `saved()` method on `SavingsGoal` would clash with the static `saved` model-event hook | Renamed to `savedAmount()` | `SavingsGoal` |
| C10 | **"Today" depends on the server's timezone** | `NepaliDate::today()` always uses `Asia/Kathmandu`; storage stays UTC | `NepaliDate::today()` |
| C11 | **Stale remittance fields** remain in the payload when the user switches the category away from remittance | The DTO keeps them only for `category = remittance` | `TransactionData::fromRequest()` |
| C12 | **Payment-method breakdown not adding up to 100 %** because `NULL` methods vanish from the grouping | `NULL` grouped under `'unset'`, shown as "Not recorded" | `spendingByPaymentMethod()`, `PaymentMethodSlice` |

## Current technical limitations

| Limitation | Impact |
| --- | --- |
| Calendar data ends at BS 2090 (AD 2034) | Dates after that are rejected |
| Single currency (NPR); remittance currency is only a label | No FX reporting |
| Recurring due-ness looks only at the current month | Missed months are not carried over |
| One household per user | No separate "family" and "flatmates" ledgers |
| Debts, goals, recurring rules and shortcuts are personal, even in a household | Partners cannot share a savings goal |
| No API | No mobile/native client, no integrations |
| Dashboard about 19 queries, report about 15 queries, all uncached | Fine for personal volumes; would need caching or consolidation at scale |
| Tests cover about half the modules; SQLite only | Regressions in newer modules or driver-specific code would not be caught |
| Email verification and app-wide rate limiting are not active | See [Security](10-security.md#not-implemented--gaps-found) |
