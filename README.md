# 🌸 HisabKitab

**A personal and household budgeting web app built for Nepal.** Every date is entered and shown in the Bikram Sambat calendar (`असोज ७, २०८३`), yearly reports follow Nepal's Shrawan–Asar fiscal year, and features cover local money habits: eSewa/Khalti wallets, remittance, informal lending (*सापटी*) and saving for Dashain.

Built with **Laravel 13 · PHP 8.3+ · Blade · Alpine.js · Tailwind CSS**, and runs on **MySQL, SQLite or SQL Server**.

---

## Why it exists

Mainstream budgeting apps assume Gregorian months, a January–December year and card payments. In Nepal, salaries, rent and festivals follow Bikram Sambat months that run 29–32 days, the tax year starts in Shrawan, and much spending goes through cash and local wallets. HisabKitab treats these as first-class concepts.

## Features

| | |
| --- | --- |
| **Dashboard** | Month's income, spending and balance with change vs last month; category breakdown; budget bar; **safe-to-spend per day**; logging streak; due bills; debts and goals at a glance |
| **Income & expenses** | BS date picker with a live English-date preview; payment method; remittance sender and currency |
| **Ledger** | Filter by type, category, BS month, fiscal year, payment method or text; edit, delete, **CSV export** |
| **Budgets** | Overall and per-category limits for each BS month, with overspend warnings |
| **Recurring items** | Rent, salary and bills become *due* on their BS day; **confirm or skip, never auto-posted**; confirmation is idempotent |
| **Quick add** | One-tap chips from pinned shortcuts, then learned habits, then local starters (*chiya* Rs 30, tempo Rs 25…) |
| **Lend / borrow** | Partial repayments and settlement, kept **outside** income and expense totals |
| **Savings goals** | Dated targets with a countdown and a "set aside per month" amount |
| **Fiscal-year reports** | Shrawan → Asar month bars, category and payment-method breakdowns |
| **Households** | Share one ledger and budget through a 6-character join code |

## Engineering highlights

- **Dual-date storage.** Each row keeps the BS date the user entered and an indexed AD `DATE` for queries, both written from one value object. ([ADR-1](docs/15-engineering-decisions.md#adr-1-store-both-a-bs-date-and-an-ad-date-on-every-dated-row))
- **In-house BS ↔ AD converter.** Day-count arithmetic from a single epoch, with Gregorian maths left to `DateTimeImmutable`; a round-trip test covers a full BS year. The same table drives the browser date picker. ([`app/Support/NepaliDate`](app/Support/NepaliDate))
- **Domain-oriented architecture.** `app/Domain/<Module>/{Models, DTOs, Enums, Repositories, Services}`, thin controllers, repository interfaces bound in one provider. ([Architecture](docs/03-architecture.md))
- **One visibility rule for shared data.** Household vs personal visibility lives in a single query scope that every ledger and budget repository uses, backed by policies for record-level access.
- **Portable across three database drivers.** SQL Server's cascade-path and cycle restrictions are handled with driver-aware foreign keys plus model hooks. ([Challenges](docs/15-engineering-decisions.md#technical-challenges-and-how-they-were-solved))
- **Correctness details.** Half-open date ranges (no lost last day), duplicate-proof household budget upserts, double-submit-safe recurring confirmation, repayments capped at the outstanding amount.

## Architecture at a glance

```mermaid
flowchart LR
    B[Browser<br/>Blade + Alpine] -->|form POST / GET| R[Routes + middleware<br/>auth · CSRF]
    R --> C[Controllers]
    C --> V[Form Requests<br/>+ Policies]
    C --> S[Domain Services]
    S --> RP[Repositories<br/>visibleTo scope]
    RP --> DB[(MySQL / SQLite /<br/>SQL Server)]
    S --> N[NepaliDate<br/>BS ↔ AD]
    C --> VW[Blade views] --> B
```

## Quick start

```bash
git clone <repository-url> hisabkitab && cd hisabkitab
composer install && npm install
cp .env.example .env && php artisan key:generate

# Quickest: SQLite. Set DB_CONNECTION=sqlite in .env, then:
touch database/database.sqlite
php artisan migrate --seed
npm run build
php artisan serve          # http://localhost:8000
```

Demo login (seeded, local only): `demo@hisabkitab.test` / `password`

MySQL and SQL Server setup and troubleshooting: [docs/11-setup.md](docs/11-setup.md). To run the server, queue and Vite together: `composer dev`.

## Tests

```bash
php artisan test
```

67 tests (unit + feature) cover BS conversion, transaction CRUD and validation, filtering, budget progress, dashboard totals, cross-user access (403), and the Breeze auth flows. **All 67 pass**, and `pint --test` is clean. Coverage gaps are listed in [docs/12-testing.md](docs/12-testing.md).

## Deployment

A free setup is included: **Vercel** (container running FrankenPHP) + **TiDB Cloud** (MySQL-compatible). It uses `Dockerfile`, `Caddyfile` and `vercel.json`. Follow [DEPLOY.md](DEPLOY.md).

## Documentation

| Area | Doc |
| --- | --- |
| Overview, scope, users | [01-overview](docs/01-overview.md) |
| Stack and rationale | [02-tech-stack](docs/02-tech-stack.md) |
| Architecture and diagrams | [03-architecture](docs/03-architecture.md) |
| Code layout | [04-project-structure](docs/04-project-structure.md) |
| Database and ER diagram | [05-database](docs/05-database.md) |
| HTTP endpoint reference | [06-http-reference](docs/06-http-reference.md) |
| Auth and authorisation | [07-authentication-and-authorization](docs/07-authentication-and-authorization.md) |
| Business rules | [08-business-logic](docs/08-business-logic.md) |
| Validation and errors | [09-validation-and-error-handling](docs/09-validation-and-error-handling.md) |
| Security | [10-security](docs/10-security.md) |
| Setup | [11-setup](docs/11-setup.md) |
| Testing | [12-testing](docs/12-testing.md) |
| Deployment | [13-deployment](docs/13-deployment.md) |
| Logging and monitoring | [14-logging-and-monitoring](docs/14-logging-and-monitoring.md) |
| Design decisions and challenges | [15-engineering-decisions](docs/15-engineering-decisions.md) |
| Roadmap and technical debt | [16-future-improvements](docs/16-future-improvements.md) |
| Changelog | [17-changelog](docs/17-changelog.md) |

## Project status

Feature-complete for personal and household use. It runs locally and is set up for a free deployment, which has not been run yet ([DEPLOY.md](DEPLOY.md)). Still open: CI, outgoing email, enforced email verification, app-wide rate limiting, and tests for the newer modules. These are tracked in [Future Improvements](docs/16-future-improvements.md).

## Credits

- BS month-length data: [`nepali-date-converter`](https://github.com/subeshb1/Nepali-Date) (MIT)
- Icons: [Lucide](https://lucide.dev) (ISC, see `app/Support/Icons/LUCIDE-LICENSE.txt`)
- Auth scaffolding: [Laravel Breeze](https://github.com/laravel/breeze)
