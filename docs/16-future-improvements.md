# 16. Future Improvements

Everything on this page is **planned or suggested, not implemented**. Items are ordered by priority within each section. IDs (S1, T1, …) are referenced from other documents.

## Immediate fixes (found during the documentation review)

| ID | Item | Effort |
| --- | --- | --- |
| F1 | Remove `.env.sqlite.bak` (contains an `APP_KEY`) from git; broaden `.gitignore` to `.env.*` with `!.env.example`; rotate the key wherever it was used | S |
| F2 | Fix the stale assertion in `DashboardTest::test_it_shows_empty_states_for_a_new_account` (expects "Your diary is empty") | XS |
| F3 | Run `./vendor/bin/pint`: 13 files currently fail the style check (unused import in `ReportService`, spacing in `DebtController`/`GoalController`, anonymous-class formatting in 8 migrations, import order in `routes/web.php`) | XS |
| F4 | `NepaliCalendarData` declares `EPOCH_AD_DAY = 13` and its docblock says "1943-04-13", while the converter (correctly, as the tests show) uses **1943-04-14**. The constants are unused. Remove them or correct them | XS |
| F5 | Rename the Composer package from the skeleton's `laravel/laravel` / "The skeleton application…" | XS |

## Testing

| ID | Item |
| --- | --- |
| T1 | Feature tests for Recurring (idempotent confirm, clamp, skip), Quick add (ordering, exclusions, move), Debts (repayment cap), Goals, Households (visibility, budget de-duplication, owner removal), Reports (fiscal-year bounds), Encouragement (streak grace), CSV export |
| T2 | Install PCOV in CI and publish a coverage figure |
| T3 | Run the suite against MySQL and SQL Server in a CI matrix, since the FK workarounds are driver-specific |
| T4 | Add Larastan (PHPStan) at a strict level. The codebase already has generics in its docblocks |

## Security

| ID | Item |
| --- | --- |
| S2 | Neutralise CSV formula injection in the export; switch to `fputcsv` |
| S3 | Enforce email verification (`implements MustVerifyEmail`) with a real mailer |
| S4 | Rate-limit the authenticated route group; add tighter limits on `/household/join` (S5) and `/transactions/export` |
| S6 | Security headers middleware (CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, HSTS) |
| S7 | Production session hardening: `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true` |
| S8 | Return 404 instead of 403 for records outside the user's visibility |
| S10 | Require password confirmation for member removal and export |
| S11 | Two-factor authentication |

## Architecture

| Item | Rationale |
| --- | --- |
| Route `RecurringService::confirm()` through `TransactionRepository::create()` | Single write path; removes the hand-set `household_id` |
| Database unique index on `budgets (household_id/user_id, year, month, category)` | Uniqueness is currently enforced only in code. Needs care because of nullable columns, e.g. a computed owner key |
| Expose the existing `RecurringService::update()` and `BudgetRepository::removeOverall()` through routes, or delete them | They are currently unreachable |
| Remove unused repository methods `TransactionRepository::betweenDates()` and `totalFor()` | Dead code |
| Remove `@tailwindcss/vite` from `package.json`, or migrate to Tailwind 4 | Currently installed but unused |
| Versioned JSON API (`/api/v1`) with Sanctum tokens, reusing the existing services and DTOs | Enables a mobile client; the service layer is already independent of HTTP |
| Household-shared goals and recurring rules | Common request for couples |
| Membership pivot (many-to-many) | Several ledgers per user |
| Handle the owner leaving a household: transfer ownership or block the action | Prevents ownerless households |

## Performance and scalability

| Item | Detail |
| --- | --- |
| Consolidate report queries | 12 per-month `totalsByTypeBetween` calls → one grouped query over the fiscal year (map AD ranges to BS months in PHP) |
| Cache dashboard and report aggregates | Per-user/household cache keys, invalidated on transaction write |
| Streak lookup | Select `DISTINCT english_date` instead of plucking every row's date over 400 days |
| Stream the CSV export | `response()->streamDownload()` + `lazy()` instead of building the whole string in memory |
| Debt/goal lists | Use aggregate subqueries (`withSum`) instead of loading all repayments and contributions |

## Features

| Feature | Notes |
| --- | --- |
| Extend the calendar table beyond BS 2090 | As official data becomes available |
| Statement import (eSewa, Khalti, bank CSV) | `PaymentMethod` was designed with this in mind (see its docblock) |
| Carry over unconfirmed recurring items from previous months | |
| Multi-currency remittance with the received NPR amount and rate | |
| Reminders (email or push) for due recurring items | Would need the queue and scheduler |
| Nepali-language UI (`lang/ne`) | Dates and numerals already support Devanagari |
| Attachments (receipt photos) | |

## Operations

| Item |
| --- |
| CI pipeline (style, tests, build), as sketched in [Deployment](13-deployment.md#suggested-ci-github-actions) |
| Dockerfile / docker-compose for local and production parity |
| Database-aware readiness endpoint |
| Error tracking (Sentry) and performance monitoring (Pulse/Nightwatch) |
| Audit logging for auth and household events |

## Technical debt

| Item | Location |
| --- | --- |
| Unused `@tailwindcss/vite` dependency | `package.json` |
| Unused epoch constants with the wrong day | `NepaliCalendarData` |
| Unused repository and service methods | `BudgetRepository::removeOverall`, `TransactionRepository::betweenDates/totalFor`, `RecurringService::update`, `RecurringRulePolicy::view` |
| Pint violations | 13 files |
| Skeleton package metadata | `composer.json` |
| `README` previously said PHP 8.2+, but Composer requires 8.3+ | Fixed in the new README |
