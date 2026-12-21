# 8. Business Logic

This document covers the rules in `app/Domain/*/Services`, the DTOs and the `NepaliDate` subsystem.

## Module map

| Module | Service(s) | Core responsibility |
| --- | --- | --- |
| NepaliDate (support) | `NepaliDateConverter`, `NepaliDate`, `NepaliFiscalYear` | Calendar maths |
| Transactions | `TransactionService`, `QuickAddService` | Ledger CRUD, listing/filtering, one-tap entries |
| Budgets | `BudgetService` | Monthly limits and progress |
| Recurring | `RecurringService` | Expected monthly items: due, confirm, skip |
| Debts | `DebtService` | Lending/borrowing outside the ledger |
| Goals | `GoalService` | Dated savings targets (sinking funds) |
| Reports | `ReportService` | Fiscal-year aggregation |
| Dashboard | `DashboardService`, `EncouragementService` | Monthly read model, streaks, wins |
| Households | `HouseholdService` | Shared ledger membership |

---

## Nepali calendar

### Conversion algorithm

`NepaliDateConverter` works by **counting days from one epoch**: BS 2000-01-01 = AD 1943-04-14.

1. On first use it pre-computes, from `NepaliCalendarData::MONTH_DAYS`, the cumulative days before each BS year and before each month within a year (`boot()`).
2. **BS → AD:** `days = daysBefore[year] + daysBefore[year][month] + day`, then `epoch + (days − 1)` using `DateTimeImmutable` in UTC.
3. **AD → BS:** `days = (ad − epoch) + 1`, then walk the cumulative tables to find the year and month.

Gregorian maths (leap years, month lengths) is left to PHP. Supported range: **BS 2000-01-01 to BS 2090-12-30** (AD 1943-04-14 to 2034-04-13). Anything outside it throws `InvalidArgumentException`, which validation turns into a friendly message.

### Value object rules (`NepaliDate`)

| Rule | Behaviour |
| --- | --- |
| Construction | Rejects month ∉ 1–12 or a day beyond that month's real length |
| `today()` | Always resolved in **Asia/Kathmandu** |
| `parse()` | Accepts only `YYYY-M(M)-D(D)` |
| `monthsUntil()` | Whole BS months, **counting the current month**, minimum 1 (so it can always be divided by) |
| `daysRemainingInMonth()` | Counts today, so it is at least 1 |
| `previousMonth()` | First day of the previous month, wrapping Baisakh → Chaitra of the previous year |
| Formatting | `असोज ७, २०८३` (Devanagari), `Asoj 7, 2083` (romanised), `2083-06-07` (storage) |

### Fiscal year (`NepaliFiscalYear`)

Nepal's fiscal year runs from **Shrawan 1 (month 4) to the last day of Asar (month 3) of the next year**. A date belongs to fiscal year `Y` if `month ≥ 4 ? year : year − 1`. Label: `2083/84`.

### Date ranges

Every "this month" or "this fiscal year" query:
1. computes the boundaries in **BS** (`startOfMonth()`, `endOfMonth()`, `NepaliFiscalYear::start()/end()`),
2. converts each boundary to AD,
3. queries `english_date >= start AND english_date < end + 1 day` (half-open).

This avoids the classic off-by-one where a `DATETIME`-backed `DATE` column at `00:00:00` falls outside `<= 'Y-m-d'`.

---

## Transactions

| Rule | Where |
| --- | --- |
| Type comes from the route (`/income` vs `/expenses`) and decides the allowed categories | `TransactionRequest`, `StoreIncomeRequest`, `StoreExpenseRequest` |
| Editing cannot change the type | `UpdateTransactionRequest::transactionType()` reads the existing row |
| Amounts are always positive; `type` carries the sign | Validation `gt:0` |
| Both dates are written from the same `NepaliDate` | `TransactionData::toAttributes()` |
| Remittance sender/currency are kept **only** when category = `remittance`. Stale values from a form are dropped | `TransactionData::fromRequest()` |
| `household_id` is a **snapshot** of the recorder's household at creation. Leaving later does not rewrite history | `EloquentTransactionRepository::create()` |
| Listing: 15 per page, newest first; a BS month filter takes priority over a fiscal-year filter | `TransactionService`, `TransactionFilters::englishDateRange()` |
| Invalid filter values are ignored, not reported as errors | `TransactionFilters::fromRequest()` |

---

## Quick add

Builds up to **6** one-tap expense chips in three passes:

```mermaid
flowchart LR
    A["1 · Pinned shortcuts<br/>(user order)"] --> D{"≥ 6?"}
    D -- yes --> OUT[First 6]
    D -- no --> B["2 · Learned:<br/>expense (category, amount) pairs<br/>used ≥ 2× in the last 90 days,<br/>most used first"]
    B --> C["3 · Starters:<br/>Chiya 30 · Tempo 25 · Khaja 100 ·<br/>Lunch 250 · Bus 50"]
    C --> F["De-duplicate by key 'category:amount'<br/>Exclude: hidden pairs,<br/>pairs covered by an active recurring rule"]
    F --> OUT2[Pinned + fill, up to 6]
```

- Recording a chip creates an **expense dated today** with no payment method, so it stays one tap.
- Pinning a pair that was hidden (or the reverse) **updates the same row**. The unique index `(user_id, category, amount)` ensures one decision per pair.
- Reordering swaps two neighbours, then rewrites every position `0..n` so positions never drift or collide.

---

## Budgets

| Rule | Detail |
| --- | --- |
| Granularity | One **overall** budget (`category = NULL`) plus optional **per-category** budgets, per BS year+month |
| Categories | Expense categories only |
| Upsert identity | Personal: `(user_id, household_id = NULL, year, month, category)`. Household: `(household_id, year, month, category)`. `user_id` is updated to the last editor but is **not part of the match**, so two members editing the same month cannot create duplicate rows |
| Removal | Category budget: submit `amount = 0`. The overall budget cannot be removed from the UI (0 is stored as a 0 limit). The repository's `removeOverall()` is not wired up |
| "Spent" | Sum of **expense** transactions visible to the user within the BS month's AD range. Debts and goal contributions are never counted |

`BudgetProgress` exposes:

| Method | Formula |
| --- | --- |
| `remaining()` | `limit − spent` (can be negative) |
| `percentage()` | `min(100, spent / limit × 100)`, for the bar width |
| `rawPercentage()` | uncapped, so the label can read "120%" |
| `barColour()` | green below 80 %, amber at 80 % or above, red when overspent |

A limit of 0 returns 0 % to avoid division by zero.

---

## Dashboard

`DashboardService::summaryFor()` builds one immutable `DashboardSummary` per request:

| Figure | Rule |
| --- | --- |
| Income / expenses / balance | This BS month's totals; balance = income − expenses |
| Change vs last month | `(current − previous) / previous × 100`, **`null`** when last month was 0 (no misleading "∞%") |
| Spending breakdown | Top **6** expense categories this month, percentages of the month's total |
| Safe to spend | Only when an overall budget exists: `max(0, budget remaining / days left in month including today)`. Flagged "tight" below **Rs 200/day**. The formula is kept simple on purpose, so users can check it in their head |
| Due recurring items | See Recurring below |
| Debts | Outstanding owed **to** you and **by** you, plus the open count |
| Goals | Not yet reached and not past their date |
| Recent | 6 latest visible transactions |

### Logging streak (`EncouragementService::streakFor`)

Days in a row on which **at least one transaction** was recorded, looking back up to 400 days. Nothing is stored; it is recomputed from the ledger.

```mermaid
flowchart TD
    S{"Logged today<br/>or yesterday?"}
    S -- yes --> C["Count back from that day,<br/>forgiving ONE single-day gap"]
    C --> R1["Streak(days, loggedToday)"]
    S -- no --> G{"Logged the day before yesterday<br/>AND that run ≥ 2 days?"}
    G -- yes --> R2["Streak(days, atRisk = true)<br/>logging today restores it"]
    G -- no --> R3["Streak(0)"]
```

- The streak is shown only when it is at least **2 days**.
- A streak ending **yesterday** is still alive, so it does not look broken every morning before the first entry.

### Last-month win

Shown **only** if last BS month had an overall budget and spending came in **under** it. Results that missed the budget are never shown here; the app praises wins and stays silent otherwise.

---

## Recurring items

Rules **never write to the ledger by themselves**. Each month they become *due*, and the user confirms or skips them. The ledger therefore records what actually happened, not what was predicted.

```mermaid
stateDiagram-v2
    [*] --> Waiting: month starts
    Waiting --> Due: today.day ≥ rule day (clamped to month length)
    Due --> Fulfilled: confirm → transaction created
    Due --> Skipped: skip → skipped_year/month = this month
    Fulfilled --> Waiting: next BS month
    Skipped --> Waiting: next BS month
    Waiting --> Paused: toggle off
    Due --> Paused: toggle off
    Paused --> Waiting: toggle on
```

| Rule | Detail |
| --- | --- |
| Day clamping | `day_of_month` 1–32; in a 29-, 30- or 31-day month it falls on the last day (`RecurringRule::dateIn`) |
| Due | Active, not skipped this month, no transaction linked this month, and its day has arrived. `daysOverdue = today.day − rule day` |
| **Idempotent confirm** | Before inserting, it looks for a transaction with this `recurring_rule_id` in the current BS month. If one exists it is returned and nothing is inserted, so a double-click or resubmitted form cannot double-charge |
| Transaction date | The rule's day in the current month, not the day of confirmation |
| Category/type consistency | Enforced at creation (`StoreRecurringRuleRequest::withValidator`) |
| Deleting a rule | Confirmed transactions remain; their link is set to `NULL` |
| Monthly totals | "Expected each month" = sum of active rules per type |
| Quick-add interaction | Category/amount pairs covered by an active rule are never offered as quick-add chips |

**Limitation:** due-ness only considers the **current** month. A rule that was never confirmed last month is not carried over.

---

## Debts (lend / borrow)

Lending Rs 2,000 to a friend is not an expense, and getting it back is not income. Debts live in their own tables so they never distort the ledger, the budget or the charts.

| Rule | Detail |
| --- | --- |
| Direction | `lent` = they owe you; `borrowed` = you owe them |
| Outstanding | `max(0, amount − Σ repayments)` |
| Settled | **Derived:** outstanding ≤ 0. There is no flag to fall out of sync |
| Over-repayment | Impossible: a repayment is capped at the outstanding amount |
| Settle in full | One repayment equal to the outstanding amount |
| Summary | Totals across **open** debts per direction; `net = owedToYou − owedByYou` |
| Scope | Personal, not shared with a household |

---

## Savings goals

A **sinking fund**: one large dated cost, such as Dashain, is turned into a monthly amount.

| Rule | Detail |
| --- | --- |
| Target date | Chosen by the user. Festival dates are lunar and published yearly, so the app does not calculate them; it only offers name suggestions with hints such as "Usually falls in Asoj or Kartik" |
| Saved / remaining | `Σ contributions`; `max(0, target − saved)` |
| Per month | `remaining / monthsUntil(target)` (counts the current month, minimum 1); 0 once reached |
| States | Reached (green) · Missed = past date and not reached (red) · In progress (yellow) |
| Countdown | "Today", "Tomorrow", "N days to go", "N days ago", "Target reached" |
| Dashboard | Shows only goals that are not reached and not past |
| Contributions | Not capped at the target |

---

## Reports

`ReportService::fiscalYear()` returns, for the visible ledger within the fiscal year:

- total income, expenses, balance;
- all expense categories by share (not limited to 6);
- **12 monthly totals, Shrawan → Asar, including empty months** (gaps in activity are meaningful);
- spending by payment method, where `NULL` is grouped as *"Not recorded"* so the slices still add up to 100 %;
- peak month (scales the bars) and average monthly spending **over months that had spending**.

> Performance note: this runs **15 aggregate queries** per report (one each for type totals, categories and payment methods, plus one per month). See [Future Improvements](16-future-improvements.md).

---

## Households

| Rule | Detail |
| --- | --- |
| Membership | A user belongs to **at most one** household (`users.household_id`); create/join is refused while in one |
| Join code | 6 random uppercase alphanumerics, regenerated until unique; input is trimmed and upper-cased |
| What is shared | Transactions and budgets (through `visibleTo`) |
| What stays personal | Debts, goals, recurring rules, quick-add shortcuts |
| Leaving | Clears membership only. Shared rows stay with the household |
| Removing members | Owner only, not themselves, and only members of their own household |
| Deleting the owner's account | The household is deleted. Members are detached and shared rows revert to `household_id = NULL` (they then appear in each recorder's personal ledger again) |

---

## Cross-module dependencies

| Consumer | Depends on | Why |
| --- | --- | --- |
| Budgets | Transactions | Spending per category |
| Quick add | Transactions, Recurring | Learn habits; exclude recurring pairs |
| Recurring | Transactions | Confirm writes a transaction; fulfilment lookup |
| Encouragement | Transactions, Budgets | Logged dates; last month's limit |
| Reports | Transactions | Aggregates |
| Dashboard | All of the above + Debts + Goals | Composition |
| Debts, Goals, Households | none | Independent |
