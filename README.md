# 🌸 HisabKitab

A small, soft personal budgeting app for Nepal — a money diary that speaks in
Bikram Sambat. Built with Laravel 13, Blade, Tailwind and Alpine.

Dates are recorded and displayed in the Nepali calendar (`असोज ७, २०८३`), while
the matching Gregorian date is stored alongside so sorting, filtering and
monthly totals stay reliable.

---

## Getting started

**Requires PHP 8.2+.** Built and tested on PHP 8.5 with Laravel 13.

### Fastest path (SQLite, no database setup)

The zip ships with `vendor/`, a working `.env`, a seeded SQLite database and
prebuilt frontend assets — so there is nothing to install:

```bash
php artisan serve
```

Open http://localhost:8000 and log in with the demo account:

- **Email:** `demo@hisabkitab.test`
- **Password:** `password`

### With MySQL

Create the database, then point `.env` at it:

```bash
mysql -u root -p -e "CREATE DATABASE hisabkitab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Set these in `.env` (see `.env.example` for the full block):

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hisabkitab
DB_USERNAME=root
DB_PASSWORD=your_password
```

Then build the schema and demo data:

```bash
php artisan migrate:fresh --seed
```

### Working on the frontend

`node_modules/` is **not** included, but the compiled assets in `public/build`
are — so the app looks right without running npm. Only install if you want to
change the CSS or JS:

```bash
npm install && npm run dev
```

---

## What's inside

| Page | What it does |
| --- | --- |
| **Home** | Greeting, today's Nepali date, income / expense / balance cards, spending breakdown, budget bar, recent entries |
| **Income** / **Expenses** | One-screen forms — amount first, tap-to-pick category, Nepali date picker with a live English preview |
| **Transactions** | Everything recorded, filtered by type, category, Nepali month or note text; edit and delete with confirmation |
| **Budget** | An overall monthly limit plus optional per-category limits, each with a progress bar |
| **Settings** | Name, email, password, and account deletion |

---

## How the Nepali calendar works here

Bikram Sambat month lengths are irregular and fixed by decree, so they come from
a reference table rather than a formula: `app/Support/NepaliDate/NepaliCalendarData.php`
covers **BS 2000–2090** (AD 1943–2034). The table is taken from the MIT-licensed
[`nepali-date-converter`](https://github.com/subeshb1/Nepali-Date).

Conversion anchors both calendars to a single epoch — **BS 2000-01-01 = AD 1943-04-14**
— and counts days from there. The Gregorian side is handled by PHP's own
`DateTimeImmutable` in UTC, so leap years and month lengths are never
re-implemented.

Every transaction stores both dates:

- `nepali_date` — a `YYYY-MM-DD` BS string, cast to a `NepaliDate` value object
- `english_date` — a real `date` column, used for all sorting, ranges and grouping

The whole supported range (33,238 days) round-trips exactly, and the conversion
is covered by `tests/Unit/NepaliDateTest.php`.

> **Range:** dates outside BS 2000–2090 are rejected with a validation message
> rather than silently converted.

---

## Project layout

Code is grouped by domain rather than by file type:

```
app/
├─ Domain/
│  ├─ Transactions/
│  │  ├─ DTOs/           TransactionData, TransactionFilters
│  │  ├─ Enums/          TransactionType, TransactionCategory (emoji, colour, label)
│  │  ├─ Models/         Transaction
│  │  ├─ Repositories/   TransactionRepository + Eloquent implementation
│  │  └─ Services/       TransactionService
│  ├─ Budgets/           same shape: DTOs, Models, Repositories, Services
│  └─ Dashboard/         DTOs + DashboardService (assembles the summary)
├─ Http/
│  ├─ Controllers/       thin — validate, delegate, redirect
│  └─ Requests/          form requests, one per action
├─ Policies/             TransactionPolicy (ownership)
├─ Providers/            DomainServiceProvider binds repository interfaces
└─ Support/NepaliDate/   NepaliDate, NepaliDateConverter, cast, validation rule
```

Repository interfaces are bound to Eloquent implementations in
`app/Providers/DomainServiceProvider.php`, so services depend on the contract.

### Reusable Blade components

`resources/views/components/` holds `card`, `button`, `stat-card`,
`transaction-row`, `transaction-form`, `progress-bar`, `spending-chart`,
`modal`, `confirm-delete`, `alert`, `empty-state`, `nav-item`, and the
`form/` set (`field`, `input`, `select`, `nepali-date`).

---

## Tests

```bash
php artisan test
```

67 tests cover date conversion (including a full-year round-trip), transaction
CRUD, validation rules, filtering, budget progress and overspending, dashboard
totals, and ownership checks — a user cannot read or modify another user's
transactions.

Code style is PSR-12, enforced with Pint:

```bash
./vendor/bin/pint --test
```

---

## Notes

- Passwords, sessions and CSRF come from Laravel Breeze.
- `user_id` is not mass-assignable; transactions are always created through the
  owning user's relationship.
- Amounts are `decimal(12,2)`. Rupee figures are shown in both Latin and
  Devanagari numerals.
- The interface respects `prefers-reduced-motion`.
