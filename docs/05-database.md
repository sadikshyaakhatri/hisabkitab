# 5. Database Design

## Overview

- **Relational** schema managed entirely through Laravel migrations (`database/migrations`).
- **9 application tables**, plus the framework tables (`password_reset_tokens`, `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`).
- All money columns are `DECIMAL(12,2)`. Floats are never stored. The maximum accepted amount is `99,999,999.99`, enforced in validation.
- Every dated row stores **two dates**: `nepali_date` (`VARCHAR(10)`, `YYYY-MM-DD` in BS) for display, and `english_date` (`DATE`) for sorting, range queries and grouping. Both are written in the same insert, from the same `NepaliDate` object.
- Enumerated values are stored as short `VARCHAR`s and cast to PHP backed enums. There are no database `ENUM` types, which keeps the schema portable across MySQL, SQLite and SQL Server.

## ER diagram

```mermaid
erDiagram
    users ||--o{ transactions : records
    users ||--o{ budgets : "sets / last edited"
    users ||--o{ recurring_rules : owns
    users ||--o{ quick_add_shortcuts : owns
    users ||--o{ debts : owns
    users ||--o{ savings_goals : owns
    users ||--o| households : "owns (owner_id)"
    households ||--o{ users : "has members (household_id)"
    households ||--o{ transactions : "shares"
    households ||--o{ budgets : "shares"
    recurring_rules ||--o{ transactions : "fulfilled by"
    debts ||--o{ debt_repayments : "repaid by"
    savings_goals ||--o{ savings_contributions : "funded by"

    users {
        bigint id PK
        bigint household_id FK "nullable"
        string household_role "owner|member, nullable"
        string name
        string email UK
        timestamp email_verified_at "nullable"
        string password "bcrypt hash"
        string remember_token
    }
    households {
        bigint id PK
        string name "max 80"
        bigint owner_id FK
        string join_code UK "6 chars used, column 8"
    }
    transactions {
        bigint id PK
        bigint user_id FK
        bigint household_id FK "nullable"
        bigint recurring_rule_id FK "nullable"
        string type "income|expense"
        decimal amount "12,2"
        string category
        string description "nullable"
        string payment_method "nullable"
        string remittance_sender "nullable"
        string remittance_source_currency "nullable"
        string nepali_date "BS YYYY-MM-DD"
        date english_date
    }
    budgets {
        bigint id PK
        bigint user_id FK
        bigint household_id FK "nullable"
        smallint year "BS"
        tinyint month "BS 1-12"
        string category "null = overall"
        decimal amount "12,2"
    }
    recurring_rules {
        bigint id PK
        bigint user_id FK
        string type
        decimal amount
        string category
        string description "nullable"
        string payment_method "nullable"
        tinyint day_of_month "1-32"
        boolean is_active
        smallint skipped_year "nullable"
        tinyint skipped_month "nullable"
    }
    quick_add_shortcuts {
        bigint id PK
        bigint user_id FK
        string category
        decimal amount
        string label "nullable"
        boolean is_hidden
        smallint position
    }
    debts {
        bigint id PK
        bigint user_id FK
        string person
        string direction "lent|borrowed"
        decimal amount
        string description "nullable"
        string nepali_date
        date english_date
    }
    debt_repayments {
        bigint id PK
        bigint debt_id FK
        decimal amount
        string nepali_date
        date english_date
    }
    savings_goals {
        bigint id PK
        bigint user_id FK
        string name
        decimal target_amount
        string target_nepali_date
        date target_english_date
    }
    savings_contributions {
        bigint id PK
        bigint savings_goal_id FK
        decimal amount
        string nepali_date
        date english_date
    }
```

All application tables also have `created_at` / `updated_at` timestamps (omitted from the diagram).

## Table reference

### `users`
Created by the Breeze migration. Household columns were added in `2026_09_24_000007`.

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `id` | BIGINT PK | no | |
| `household_id` | BIGINT FK → `households.id` | yes | `ON DELETE SET NULL` (see [multi-driver](#multi-driver-support)) |
| `household_role` | VARCHAR(16) | yes | `owner` / `member` (`HouseholdRole` enum) |
| `name` | VARCHAR(255) | no | |
| `email` | VARCHAR(255) | no | **unique** |
| `email_verified_at` | TIMESTAMP | yes | |
| `password` | VARCHAR(255) | no | bcrypt hash; `'hashed'` cast |
| `remember_token` | VARCHAR(100) | yes | |

### `households`

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `id` | BIGINT PK | no | |
| `name` | VARCHAR(80) | no | |
| `owner_id` | BIGINT FK → `users.id` | no | `ON DELETE CASCADE` |
| `join_code` | VARCHAR(8) | no | **unique**; 6 uppercase alphanumerics generated |

### `transactions`

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `id` | BIGINT PK | no | |
| `user_id` | BIGINT FK → `users.id` | no | `ON DELETE CASCADE`; the recorder |
| `household_id` | BIGINT FK → `households.id` | yes | Snapshot of the recorder's household **at creation**; `ON DELETE SET NULL` |
| `recurring_rule_id` | BIGINT FK → `recurring_rules.id` | yes | Set when created by confirming a rule; `ON DELETE SET NULL` |
| `type` | VARCHAR(16) | no | `income` / `expense` |
| `amount` | DECIMAL(12,2) | no | Always positive; `type` gives the sign |
| `category` | VARCHAR(32) | no | `TransactionCategory`; must belong to `type` |
| `description` | VARCHAR(255) | yes | |
| `payment_method` | VARCHAR(16) | yes | `cash`, `esewa`, `khalti`, `connect_ips`, `bank`, `card`, `other` |
| `remittance_sender` | VARCHAR(80) | yes | Only kept when category = `remittance` |
| `remittance_source_currency` | VARCHAR(8) | yes | Upper-cased label (e.g. `QAR`). No conversion is performed |
| `nepali_date` | VARCHAR(10) | no | BS `YYYY-MM-DD` |
| `english_date` | DATE | no | AD equivalent |

**Indexes:** `(user_id, english_date)`, `(user_id, type)`, `(user_id, category)`, `(user_id, payment_method)`, `(household_id, english_date)`.

### `budgets`

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `id` | BIGINT PK | no | |
| `user_id` | BIGINT FK → `users.id` | no | `ON DELETE CASCADE`. Personal: the owner. Household: the last editor |
| `household_id` | BIGINT FK → `households.id` | yes | Set → shared by the household |
| `year` | SMALLINT UNSIGNED | no | BS year |
| `month` | TINYINT UNSIGNED | no | BS month 1–12 |
| `category` | VARCHAR(32) | yes | `NULL` = overall monthly budget |
| `amount` | DECIMAL(12,2) | no | |

**Indexes:** `(user_id, year, month)`, `(household_id, year, month)`.
**Uniqueness:** enforced in application code through `updateOrCreate` on (owner, year, month, category). There is **no** database unique constraint.

### `recurring_rules`

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `user_id` | FK → `users.id` | no | `ON DELETE CASCADE` |
| `type`, `amount`, `category`, `description`, `payment_method` | as `transactions` | | Template for the transaction created on confirm |
| `day_of_month` | TINYINT UNSIGNED | no | 1–32; clamped to the BS month's length |
| `is_active` | BOOLEAN | no | default `true` |
| `skipped_year`, `skipped_month` | SMALLINT / TINYINT | yes | The one BS month the user chose to skip |

**Index:** `(user_id, is_active)`.

### `quick_add_shortcuts`

| Column | Type | Null | Notes |
| --- | --- | --- | --- |
| `user_id` | FK → `users.id` | no | `ON DELETE CASCADE` |
| `category` | VARCHAR(32) | no | Expense categories only (validated) |
| `amount` | DECIMAL(12,2) | no | |
| `label` | VARCHAR(255) | yes | Validated to max 40 chars |
| `is_hidden` | BOOLEAN | no | `true` = "never suggest this"; `false` = pinned |
| `position` | SMALLINT UNSIGNED | no | Order among pinned chips |

**Unique:** `(user_id, category, amount)`, so each pair has one decision: pinned or hidden.

### `debts` / `debt_repayments`

| Table | Key columns | Notes |
| --- | --- | --- |
| `debts` | `user_id` FK (cascade), `person` (≤80 validated), `direction` (`lent`/`borrowed`), `amount`, `description`, `nepali_date`, `english_date` | Indexes `(user_id, direction)`, `(user_id, english_date)` |
| `debt_repayments` | `debt_id` FK (cascade), `amount`, `nepali_date`, `english_date` | Index `debt_id`. "Settled" is **derived** (repayments ≥ principal), not stored |

### `savings_goals` / `savings_contributions`

| Table | Key columns | Notes |
| --- | --- | --- |
| `savings_goals` | `user_id` FK (cascade), `name` (≤60 validated), `target_amount`, `target_nepali_date`, `target_english_date` | Index `(user_id, target_english_date)` |
| `savings_contributions` | `savings_goal_id` FK (cascade), `amount`, `nepali_date`, `english_date` | Index `savings_goal_id`. "Reached" is derived |

## Relationships and delete behaviour

| Parent → child | On parent delete |
| --- | --- |
| `users` → transactions, budgets, recurring_rules, quick_add_shortcuts, debts, savings_goals | CASCADE |
| `users` → `households` (owner) | CASCADE (the `User::deleting` hook deletes owned households through the model first) |
| `households` → `users.household_id`, `transactions.household_id`, `budgets.household_id` | SET NULL (and the `Household::deleting` hook nulls them explicitly) |
| `recurring_rules` → `transactions.recurring_rule_id` | SET NULL (and the `RecurringRule::deleting` hook nulls it explicitly) |
| `debts` → `debt_repayments`; `savings_goals` → `savings_contributions` | CASCADE |

### Multi-driver support

SQL Server rejects schemas with **multiple cascade paths** or **cycles** (e.g. `users → households → users`, or `users → transactions` both directly and via `households`). Three migrations therefore choose the FK action at runtime:

```php
// 2026_09_24_000007_create_households_table.php
DB::getDriverName() === 'sqlsrv' ? $foreign->noActionOnDelete() : $foreign->nullOnDelete();
```

On SQL Server the FK is `NO ACTION`, and Eloquent `deleting` hooks in `User`, `Household` and `RecurringRule` perform the nulling instead. The hooks also run on MySQL and SQLite, where they are redundant but harmless. One SQL detail follows from this: `frequentExpenses()` repeats `COUNT(*)` in `HAVING`, because SQL Server cannot refer to a select alias there.

## Indexing rationale

- Every list and aggregate query is filtered by the **visibility scope** (`user_id = ? AND household_id IS NULL`, or `household_id = ?`) and usually by a date range. The composite `(user_id, english_date)` and `(household_id, english_date)` indexes serve the dashboard, reports and listing.
- Date ranges are written as `english_date >= :start AND english_date < :dayAfterEnd`. These are plain comparisons with no functions on the column, so the indexes stay usable. They also avoid losing the final day when a driver stores `DATE` values with a `00:00:00` time part.

## Migration strategy

- **Forward-only, additive history.** New behaviour is added through new migrations (e.g. `…_add_payment_method_to_transactions_table`), never by editing earlier ones.
- **Every migration has a working `down()`**, including FK and index drops.
- **Removed features are dropped explicitly.** `…_drop_emoji_from_transactions_table` removes the per-row emoji column after the UI moved to category icons.
- Naming follows Laravel's `YYYY_MM_DD_NNNNNN_description.php`.

| Command | Use |
| --- | --- |
| `php artisan migrate` | Apply pending migrations |
| `php artisan migrate:fresh --seed` | Rebuild locally with the demo account (**destroys data**) |
| `php artisan migrate:rollback` | Undo the last batch |
| `php artisan migrate:status` | Show what has run |

### Migration history

| Migration | Change |
| --- | --- |
| `0001_01_01_000000…000002` | Laravel/Breeze: users, password resets, sessions, cache, jobs |
| `2026_09_23_000001` | `transactions` |
| `2026_09_23_000002` | `budgets` |
| `2026_09_23_000003` | Drop `transactions.emoji` |
| `2026_09_24_000001` | `recurring_rules` + `transactions.recurring_rule_id` |
| `2026_09_24_000002` | `quick_add_shortcuts` |
| `2026_09_24_000003` | `debts`, `debt_repayments` |
| `2026_09_24_000004` | `savings_goals`, `savings_contributions` |
| `2026_09_24_000005` | `payment_method` on transactions and recurring rules |
| `2026_09_24_000006` | Remittance sender / source currency on transactions |
| `2026_09_24_000007` | `households` + `users.household_id/household_role` |
| `2026_09_24_000008` | `household_id` on transactions and budgets |

## Seed data

`php artisan db:seed` runs `DemoSeeder`. It creates or resets **one local demo account** with the current and previous BS month's transactions, overall and category budgets, three recurring rules, one lent and one borrowed debt, and a Dashain savings goal. It is idempotent: it deletes the demo user's rows before reseeding.

| Field | Value |
| --- | --- |
| Email | `demo@hisabkitab.test` |
| Password | `password` |

> These are **local development credentials only**. Never run `DemoSeeder` against a production database.
