# 6. HTTP Endpoint Reference

> **This application has no JSON/REST API.** It is a server-rendered web app. Every endpoint below takes a browser request with a session cookie: `GET` returns an HTML page, and write requests are HTML form submissions that answer with a **redirect + flash message**. This document covers those endpoints with the detail you would expect from API docs. [Future Improvements](16-future-improvements.md) discusses adding a real API.

## Conventions (apply to every endpoint)

| Aspect | Behaviour |
| --- | --- |
| Base URL | `APP_URL` (local: `http://localhost:8000`) |
| Middleware group | `web`: sessions, cookie encryption, CSRF verification, route-model binding |
| Authentication | Session cookie (`hisabkitab-session` by default). Unauthenticated requests to protected routes get **302 → `/login`** |
| CSRF | Every `POST`/`PUT`/`PATCH`/`DELETE` needs `_token` (form field) or an `X-CSRF-TOKEN` header. Missing or invalid → **419** |
| Method spoofing | HTML forms send `POST` with `_method` set to `PUT`, `PATCH` or `DELETE` |
| Content type | `application/x-www-form-urlencoded` (HTML forms) |
| Success (write) | **302** redirect with session flash `status` (a user-facing message) |
| Validation failure | **302** back to the previous URL with `errors` and old input in the session. If the request sends `Accept: application/json`, Laravel returns **422** JSON instead (`bootstrap/app.php`, `shouldRenderJsonWhen`) |
| Policy failure | **403** |
| Unknown route-model ID | **404** |
| Amount fields | `numeric`, `> 0` (budgets allow `0`), `≤ 99999999.99` |
| BS date fields | `YYYY-MM-DD`, must exist in the BS calendar, years 2000–2090 (`ValidNepaliDate`) |

### Standard error shapes

**HTML (default).** A redirect back. The view renders `$errors` next to each field:

```http
HTTP/1.1 302 Found
Location: http://localhost:8000/expenses/add
Set-Cookie: hisabkitab-session=…
```

**JSON (only when `Accept: application/json`).** Laravel's standard validation payload:

```json
{
  "message": "The amount needs to be more than zero. (and 1 more error)",
  "errors": {
    "amount": ["The amount needs to be more than zero."],
    "nepali_date": ["Please pick a valid Nepali date (for example 2083-06-07)."]
  }
}
```

### Enumerations used in requests

| Enum | Values |
| --- | --- |
| `type` | `income`, `expense` |
| Income `category` | `salary`, `freelance`, `remittance`, `gift`, `other_income` |
| Expense `category` | `food`, `transportation`, `shopping`, `bills`, `entertainment`, `health`, `education`, `coffee`, `other_expense` |
| `payment_method` | `cash`, `esewa`, `khalti`, `connect_ips`, `bank`, `card`, `other` |
| `direction` | `lent`, `borrowed` |

---

## Route summary

| Module | Method | URI | Name | Auth |
| --- | --- | --- | --- | --- |
| Public | GET | `/` | `welcome` | none |
| Health | GET | `/up` | n/a | none |
| Dashboard | GET | `/dashboard` | `dashboard` | auth, verified |
| Transactions | GET | `/income/add` | `income.create` | auth, verified |
| | POST | `/income` | `income.store` | auth, verified |
| | GET | `/expenses/add` | `expenses.create` | auth, verified |
| | POST | `/expenses` | `expenses.store` | auth, verified |
| | GET | `/transactions` | `transactions.index` | auth, verified |
| | GET | `/transactions/export` | `transactions.export` | auth, verified |
| | GET | `/transactions/{transaction}/edit` | `transactions.edit` | auth, verified + policy |
| | PUT | `/transactions/{transaction}` | `transactions.update` | auth, verified + policy |
| | DELETE | `/transactions/{transaction}` | `transactions.destroy` | auth, verified + policy |
| Quick add | GET | `/quick-add` | `quick-add.index` | auth, verified |
| | POST | `/quick-add/record` | `quick-add.record` | auth, verified |
| | POST | `/quick-add/shortcuts` | `quick-add.shortcuts.store` | auth, verified |
| | PATCH | `/quick-add/shortcuts/{shortcut}` | `quick-add.shortcuts.update` | + policy |
| | POST | `/quick-add/shortcuts/{shortcut}/move` | `quick-add.shortcuts.move` | + policy |
| | DELETE | `/quick-add/shortcuts/{shortcut}` | `quick-add.shortcuts.destroy` | + policy |
| Budgets | GET | `/budget` | `budgets.index` | auth, verified |
| | POST | `/budget` | `budgets.store` | auth, verified |
| Reports | GET | `/reports` | `reports.index` | auth, verified |
| Lend/borrow | GET | `/lend-borrow` | `debts.index` | auth, verified |
| | POST | `/lend-borrow` | `debts.store` | auth, verified |
| | POST | `/lend-borrow/{debt}/repay` | `debts.repay` | + policy |
| | POST | `/lend-borrow/{debt}/settle` | `debts.settle` | + policy |
| | DELETE | `/lend-borrow/{debt}` | `debts.destroy` | + policy |
| Goals | GET | `/goals` | `goals.index` | auth, verified |
| | POST | `/goals` | `goals.store` | auth, verified |
| | POST | `/goals/{goal}/contribute` | `goals.contribute` | + policy |
| | DELETE | `/goals/{goal}` | `goals.destroy` | + policy |
| Recurring | GET | `/recurring` | `recurring.index` | auth, verified |
| | POST | `/recurring` | `recurring.store` | auth, verified |
| | POST | `/recurring/{rule}/confirm` | `recurring.confirm` | + policy |
| | POST | `/recurring/{rule}/skip` | `recurring.skip` | + policy |
| | PATCH | `/recurring/{rule}/toggle` | `recurring.toggle` | + policy |
| | DELETE | `/recurring/{rule}` | `recurring.destroy` | + policy |
| Household | GET | `/household` | `household.index` | auth, verified |
| | POST | `/household` | `household.store` | auth, verified |
| | POST | `/household/join` | `household.join` | auth, verified |
| | POST | `/household/leave` | `household.leave` | auth, verified |
| | DELETE | `/household/members/{member}` | `household.members.destroy` | owner check in service |
| | GET | `/household/join`, `/household/leave` | n/a | redirect → `/household` |
| Settings | GET / PATCH / DELETE | `/settings` | `profile.edit/update/destroy` | auth |
| Auth | see [Authentication](07-authentication-and-authorization.md#auth-endpoints) | | | |

"+ policy" means the controller calls `$this->authorize(...)` on the bound model. See [Authorization](07-authentication-and-authorization.md#authorization).

---

## Dashboard

### `GET /dashboard`
Renders the monthly overview for the current BS month (resolved in `Asia/Kathmandu`).

| | |
| --- | --- |
| Controller | `DashboardController::__invoke` → `DashboardService::summaryFor()` |
| Response | `200` HTML (`dashboard.blade.php`) with a `DashboardSummary`: income, expenses, balance, % change vs last month, top-6 spending categories, overall budget progress, safe-to-spend/day, quick-add chips, due recurring rules, logging streak, last-month win, debt summary, active goals, 6 most recent transactions |

---

## Transactions

### `POST /income` and `POST /expenses`
Record a transaction. The **type comes from the route**, not the payload, so the allowed categories narrow to that type.

| | |
| --- | --- |
| Form Request | `StoreIncomeRequest` / `StoreExpenseRequest` (extend `TransactionRequest`) |
| Service | `TransactionService::record()` |

**Body**

| Field | Rules | Notes |
| --- | --- | --- |
| `amount` | required, numeric, `gt:0`, `max:99999999.99` | |
| `category` | required, in the categories of this type | An income category on `/expenses` is rejected |
| `nepali_date` | required, string, `ValidNepaliDate` | `english_date` is derived on the server |
| `description` | nullable, string, max 255 | Trimmed; empty → `null` |
| `payment_method` | nullable, `payment_method` enum | Unknown values → `null` |
| `remittance_sender` | nullable, string, max 80 | **Discarded** unless `category=remittance` |
| `remittance_source_currency` | nullable, string, max 8 | Upper-cased; discarded unless remittance |

**Example**

```http
POST /expenses HTTP/1.1
Content-Type: application/x-www-form-urlencoded

_token=…&amount=450&category=food&nepali_date=2083-06-07&description=Momo+with+friends&payment_method=esewa
```

```http
HTTP/1.1 302 Found
Location: /dashboard
# session flash: status = "Expense added."
```

Stored row: `amount=450.00`, `nepali_date='2083-06-07'`, `english_date='2026-09-23'`, `household_id` = the recorder's current household (or `NULL`).

**Errors:** `amount` ≤ 0 → *"The amount needs to be more than zero."*; non-existent date such as `2083-06-33` → *"Please pick a valid Nepali date (for example 2083-06-07)."*; `category=salary` on `/expenses` → *"Please choose a category from the list."*

### `GET /income/add`, `GET /expenses/add`
Render `transactions/create.blade.php` with the type's categories and today's BS date preselected.

### `GET /transactions`
Paginated ledger, 15 per page, newest first (`english_date DESC, id DESC`). Shows rows **visible to the user**: the household ledger if the user is in a household, otherwise their personal rows.

**Query parameters** (all optional; invalid values are **silently ignored**, never errors)

| Param | Accepted | Effect |
| --- | --- | --- |
| `type` | `income` / `expense` | Filter by type |
| `category` | any category value | Filter by category |
| `year` + `month` | BS year 2000–2090 + month 1–12 (both required) | That BS month's AD range |
| `fiscal_year` | BS start year (2000–2089) | Shrawan 1 `year` → end of Asar `year+1`. Ignored when `year`+`month` are given |
| `payment_method` | enum value | Filter by method |
| `search` | string, trimmed, first 100 chars | `description LIKE %search%` |
| `page` | integer | Pagination. Filters persist through `withQueryString()` |

Example: `GET /transactions?type=expense&category=food&year=2083&month=6`

### `GET /transactions/export`
Downloads **all** visible transactions as CSV (filters are not applied), ordered by date ascending.

```http
HTTP/1.1 200 OK
Content-Type: text/csv
Content-Disposition: attachment; filename="hisabkitab-transactions-2026-12-21.csv"

Nepali date,English date,Type,Category,Description,Amount,Payment method
2083-06-07,2026-09-23,expense,Food,"Momo with friends",450.00,eSewa
```

### `GET /transactions/{transaction}/edit`
`200` edit form. `403` if the policy denies access.

### `PUT /transactions/{transaction}`
Updates a transaction. Body is the same as create. The **type cannot change**: categories are restricted to the existing row's type. `UpdateTransactionRequest::authorize()` runs the policy **before** validation, so a foreign transaction gets `403` and is never validated. Success → `302 /transactions`, flash *"Transaction updated."*

### `DELETE /transactions/{transaction}`
`302 /transactions`, flash *"Transaction deleted."*; `403` if not permitted.

---

## Quick add

### `POST /quick-add/record`
One-tap expense dated **today** (BS, Kathmandu time). No payment method is set.

| Field | Rules |
| --- | --- |
| `amount` | required, numeric, `gt:0`, max 99999999.99 |
| `category` | required, expense category |
| `description` | nullable, string, max 255 |

Success → `302 back`, flash e.g. *"Chiya Rs. 30 added."*

### `POST /quick-add/shortcuts`
Pin or hide a category/amount pair. If a row for the pair exists, it is **updated** (pinned ↔ hidden) instead of colliding with the unique index.

| Field | Rules |
| --- | --- |
| `category` | required, expense category (*"Quick add is for expenses, so pick an expense category."*) |
| `amount` | required, numeric, `gt:0`, max 99999999.99 |
| `label` | nullable, string, max 40 |
| `is_hidden` | nullable, boolean. `1` = hide, absent/`0` = pin |

### `PATCH /quick-add/shortcuts/{shortcut}`
Same body. Renames, re-prices or re-hides a shortcut. Policy: owner only.

### `POST /quick-add/shortcuts/{shortcut}/move`
`direction=up` moves the chip one slot earlier; any other value moves it later. Moves past either end are ignored. Positions are rewritten so they stay contiguous. Response: `302 back` with no flash.

### `DELETE /quick-add/shortcuts/{shortcut}`
Removes the pin or hide. Flash *"{label} removed from quick add."*

### `GET /quick-add`
Manage screen: pinned shortcuts, learned suggestions not yet pinned, hidden pairs, and the 6-chip limit.

---

## Budgets

### `GET /budget`
| Query | Accepted | Default |
| --- | --- | --- |
| `year` | BS 2000–2090 | current BS year |
| `month` | 1–12 | current BS month |

Out-of-range values fall back to the current month. The page shows the overall budget, overall progress, and per-category progress.

### `POST /budget`
Sets the overall or a category budget for a BS month. In a household, the budget is **shared**.

| Field | Rules |
| --- | --- |
| `year` | required, integer, 2000–2090 |
| `month` | required, integer, 1–12 |
| `amount` | required, numeric, `gte:0`, max 99999999.99 |
| `category` | nullable, expense category only |

| Input | Effect | Flash |
| --- | --- | --- |
| no `category` | Upsert the overall budget (an `amount` of `0` is stored as a 0 limit) | *"Monthly budget saved 🌸"* |
| `category` + `amount` > 0 | Upsert that category's budget | *"Category budget saved ✨"* |
| `category` + `amount` = 0 | **Delete** that category's budget | *"Category budget removed"* |

Redirect: `302 /budget?year=…&month=…`

---

## Reports

### `GET /reports`
| Query | Accepted | Default |
| --- | --- | --- |
| `fiscal_year` | BS start year, 2000–2089 | current fiscal year |

Returns a `FiscalYearReport`: income, expenses, balance, full category breakdown, 12 monthly totals (Shrawan→Asar, empty months included), payment-method split (*"Not recorded"* for `NULL`), and a picker for the 6 most recent fiscal years.

---

## Lend / borrow (debts)

Debts are **personal**, even inside a household, and never count toward income, expenses or budgets.

### `POST /lend-borrow`
| Field | Rules | Message on failure |
| --- | --- | --- |
| `person` | required, string, max 80 | *"Whose money is it? Add a name."* |
| `direction` | required, `lent` / `borrowed` | *"Choose whether you lent it or borrowed it."* |
| `amount` | required, numeric, `gt:0`, max 99999999.99 | *"The amount needs to be more than zero."* |
| `nepali_date` | required, `ValidNepaliDate` | *"Please pick a date."* |
| `description` | nullable, string, max 255 | n/a |

Success → `302 /lend-borrow`, flash e.g. *"Lent Rs. 2,000 to Aashish."*

### `POST /lend-borrow/{debt}/repay`
| Field | Rules |
| --- | --- |
| `amount` | required, numeric, `gt:0` |

The amount is **capped at the outstanding balance**, so a debt can never go negative. Flash: *"Rs. 500 recorded — Rs. 1,500 still outstanding."* or *"{person} is all settled."*

### `POST /lend-borrow/{debt}/settle`
Records one repayment for whatever is outstanding. No body.

### `DELETE /lend-borrow/{debt}`
Deletes the debt and its repayments (cascade).

---

## Savings goals

### `POST /goals`
| Field | Rules |
| --- | --- |
| `name` | required, string, max 60 |
| `target_amount` | required, numeric, `gt:0`, max 99999999.99 |
| `target_nepali_date` | required, `ValidNepaliDate` |

### `POST /goals/{goal}/contribute`
`amount`: required, numeric, `gt:0`. Contributions are **not** capped at the target. Flash: *"Rs. 2,000 added — Rs. 8,000 to go."* or *"{name} is fully saved for."*

### `DELETE /goals/{goal}`
Deletes the goal and its contributions.

---

## Recurring items

### `POST /recurring`
| Field | Rules |
| --- | --- |
| `type` | required, `income` / `expense` |
| `amount` | required, numeric, `gt:0`, max 99999999.99 |
| `category` | required, category enum, **must belong to `type`** (cross-field check: *"Salary belongs to Income, not Expense."*) |
| `day_of_month` | required, integer, 1–32. Clamped to the month length (29–32) |
| `description` | nullable, string, max 255 |
| `payment_method` | nullable, enum |

### `POST /recurring/{rule}/confirm`
Creates the real transaction, dated on the rule's day in the **current** BS month. **Idempotent per month:** if a transaction for this rule already exists in the month, that transaction is returned and nothing is inserted. Flash: *"Room rent Rs. 4,500 recorded."*

### `POST /recurring/{rule}/skip`
Marks the current BS month as skipped (`skipped_year`/`skipped_month`), so the rule is not offered again this month.

### `PATCH /recurring/{rule}/toggle`
Pauses or resumes the rule (`is_active`).

### `DELETE /recurring/{rule}`
Deletes the rule. Transactions already confirmed from it are **kept**, with `recurring_rule_id` set to `NULL`.

> There is **no edit endpoint** for recurring rules, even though `RecurringService::update()` exists.

---

## Household

### `POST /household`, create
| Field | Rules |
| --- | --- |
| `name` | required, string, max 80. **Fails if the user is already in a household** |

Generates a unique 6-character uppercase join code. The creator becomes `owner`.

### `POST /household/join`
| Field | Rules |
| --- | --- |
| `join_code` | required, string, max 8. Trimmed and upper-cased. Fails if already in a household |

An unknown code → `302 /household` with error *"No household uses that code. Double-check it and try again."*

### `POST /household/leave`
Clears `household_id` and `household_role`. The household and its shared rows remain.

### `DELETE /household/members/{member}`
Owner only, and not on themselves. The member must belong to the owner's household. `404` if the caller has no household; `403` otherwise when not permitted.

### `GET /household/join`, `GET /household/leave`
Redirect to `/household`. This covers a page refresh or bookmark after a POST.

---

## Settings (profile)

Requires `auth` only (not `verified`).

| Method | URI | Body | Result |
| --- | --- | --- | --- |
| GET | `/settings` | n/a | Profile, password and delete-account forms |
| PATCH | `/settings` | `name` (required, ≤255), `email` (required, lowercase, email, ≤255, unique except self) | Saves. If the email changed, `email_verified_at` is reset. Flash `profile-updated` |
| DELETE | `/settings` | `password` (required, `current_password`, error bag `userDeletion`) | Logs out, deletes the user (cascades all owned data and owned households), invalidates the session, `302 /` |

---

## Health

### `GET /up`
Laravel's built-in health route (`bootstrap/app.php`). Returns `200` with a simple HTML page when the app boots, and `500` if booting throws an exception. It does **not** check the database.
