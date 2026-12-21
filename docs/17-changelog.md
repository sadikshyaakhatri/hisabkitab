# 17. Changelog and Version History

The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/). The project uses [Semantic Versioning](https://semver.org/) from here on.

> **Source of this history.** Git holds a single commit (`38ef05f Initial project setup`). The entries below are reconstructed from **migration timestamps** and code comments, which record when each schema change was made. No release tags exist yet.

## [Unreleased]

### Documentation
- Added the `docs/` set (architecture, database, HTTP reference, auth, business logic, security, setup, testing, deployment, logging, engineering decisions, roadmap) and rewrote the root `README.md`.

### Known issues
- 1 of 67 tests fails (stale string assertion in `DashboardTest`).
- `pint --test` reports 13 files.
- `.env.sqlite.bak` with an `APP_KEY` is committed.

## [0.1.0] - 2026-09-24 (initial commit, untagged)

### Added: 2026-09-24
- **Households**: create/join with a 6-character code, leave, owner removes members; shared transaction ledger and budgets (`households`, `users.household_id/role`, `household_id` on transactions and budgets).
- **Remittance details** on transactions: sender and source-currency label.
- **Payment method** on transactions and recurring rules (cash, eSewa, Khalti, connectIPS, bank, card, other), with a breakdown on reports.
- **Savings goals** with contributions, months-left countdown and per-month target.
- **Lend / borrow** tracking with partial repayments and settle-in-full, kept out of the ledger.
- **Quick-add shortcuts**: pin, rename, reorder, hide; learned suggestions from 90 days of habits.
- **Recurring items**: monthly rules that become due and are confirmed or skipped; idempotent confirmation.
- **Fiscal-year reports** (Shrawan–Asar) with monthly bars and category/payment breakdowns.
- **Dashboard extras**: safe-to-spend per day, logging streak with one-day grace, last month's under-budget win, change vs last month.
- **CSV export** of the ledger.
- SQL Server compatibility for foreign keys (model hooks replace the cascades it rejects).

### Changed: 2026-09-23
- Replaced the per-transaction emoji with category icons (Lucide); dropped `transactions.emoji`.

### Added: 2026-09-23
- Core app on Laravel 13 + Breeze: registration, login, password reset, profile.
- **Bikram Sambat date system**: converter (BS 2000–2090), `NepaliDate` value object, Eloquent cast, validation rule, Alpine date picker with live AD preview.
- **Transactions**: income and expense entry, listing with filters, edit, delete.
- **Budgets**: overall and per-category monthly limits per BS month, with progress.
- Dashboard with monthly totals, spending breakdown and recent entries.
- Demo seeder, unit tests for date conversion, feature tests for transactions, budgets, dashboard and auth.

[Unreleased]: #unreleased
[0.1.0]: #010---2026-09-24-initial-commit-untagged
