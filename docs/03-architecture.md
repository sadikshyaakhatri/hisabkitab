# 3. System Architecture

## High-level architecture

HisabKitab is a **single deployable Laravel monolith** that renders HTML on the server. It has no separate API tier, no message broker, and no third-party service calls at runtime, apart from the browser loading web fonts.

```mermaid
flowchart LR
    Browser["Browser<br/>(Blade HTML + Alpine.js)"]
    subgraph Server["Laravel 13 application"]
        Router["Router<br/>routes/web.php, routes/auth.php"]
        MW["Middleware<br/>web · auth · verified · signed · throttle"]
        Ctrl["Controllers<br/>app/Http/Controllers"]
        Req["Form Requests<br/>app/Http/Requests"]
        Pol["Policies<br/>app/Policies"]
        Svc["Domain Services<br/>app/Domain/*/Services"]
        Repo["Repositories<br/>app/Domain/*/Repositories"]
        Models["Eloquent Models + Casts<br/>app/Domain/*/Models"]
        BS["NepaliDate subsystem<br/>app/Support/NepaliDate"]
        Views["Blade views + components<br/>resources/views"]
    end
    DB[("Relational DB<br/>MySQL · SQLite · SQL Server")]
    Fonts["fonts.bunny.net"]

    Browser -- "HTML form POST / GET<br/>session cookie + CSRF token" --> Router
    Router --> MW --> Ctrl
    Ctrl --> Req
    Ctrl --> Pol
    Ctrl --> Svc --> Repo --> Models --> DB
    Svc --> BS
    Models --> BS
    Ctrl --> Views --> Browser
    Browser -. CSS fonts .-> Fonts
```

Sessions, cache and the queue all use the **database** driver by default (`.env.example`), so one database server is the only stateful dependency.

## Application architecture (layers)

| Layer | Location | Responsibility | Must not |
| --- | --- | --- | --- |
| **Routing** | `routes/web.php`, `routes/auth.php` | Map URLs to controllers; apply `auth` / `verified` / `guest` middleware | Contain logic |
| **HTTP / Controllers** | `app/Http/Controllers` | Resolve the user, authorise, build a DTO from validated input, call one service, choose a view or redirect and set a flash message | Query the database directly or hold business rules |
| **Validation** | `app/Http/Requests` | Field rules, human-friendly messages, cross-field checks (`withValidator`) | Persist anything |
| **Authorisation** | `app/Policies` | Ownership and household-membership checks per model | n/a |
| **Domain services** | `app/Domain/*/Services` | Business rules and orchestration (e.g. "a rule lands once per month", "repayment never exceeds outstanding") | Know about HTTP |
| **DTOs** | `app/Domain/*/DTOs` | Immutable carriers: input data (`TransactionData`) and computed read models (`BudgetProgress`, `DashboardSummary`) | Hit the database |
| **Repositories** | `app/Domain/*/Repositories` | Interface + Eloquent implementation; all query construction, including the **visibility scope** | Contain business decisions |
| **Models** | `app/Domain/*/Models`, `app/Models/User.php` | Schema mapping, casts (enums, `NepaliDateCast`), relationships, small derived values (`Debt::outstanding()`) | n/a |
| **Support** | `app/Support/NepaliDate`, `app/Support/Icons` | Framework-agnostic utilities | Depend on domain code |
| **Presentation** | `resources/views` | Blade pages and components; Alpine for client-side behaviour | Compute business figures |

Repository bindings are declared once in [`DomainServiceProvider`](../app/Providers/DomainServiceProvider.php):

```php
public array $bindings = [
    TransactionRepository::class => EloquentTransactionRepository::class,
    BudgetRepository::class      => EloquentBudgetRepository::class,
    // … Recurring, QuickAddShortcut, Debt, Goal, Household
];
```

## Component responsibilities (domain modules)

```mermaid
flowchart TB
    subgraph Dashboard
        DS[DashboardService]
        ES[EncouragementService]
    end
    subgraph Transactions
        TS[TransactionService]
        QS[QuickAddService]
        TR[(TransactionRepository)]
        QR[(QuickAddShortcutRepository)]
    end
    subgraph Budgets
        BSv[BudgetService]
        BR[(BudgetRepository)]
    end
    subgraph Recurring
        RS[RecurringService]
        RR[(RecurringRuleRepository)]
    end
    subgraph Debts
        DSv[DebtService]
        DR[(DebtRepository)]
    end
    subgraph Goals
        GS[GoalService]
        GR[(GoalRepository)]
    end
    subgraph Reports
        RpS[ReportService]
    end
    subgraph Households
        HS[HouseholdService]
        HR[(HouseholdRepository)]
    end

    DS --> TR & BSv & QS & RS & ES & DSv & GS
    ES --> TR & BR
    BSv --> BR & TR
    QS --> TR & QR & RR
    TS --> TR
    RS --> RR
    DSv --> DR
    GS --> GR
    RpS --> TR
    HS --> HR
```

`DashboardService` is the only aggregator. It composes seven collaborators into one `DashboardSummary` DTO so that the dashboard view receives a single, fully computed object.

## Request–response lifecycle

Example: **recording an expense** (`POST /expenses`).

```mermaid
sequenceDiagram
    autonumber
    actor U as User (browser)
    participant R as Router + middleware
    participant FR as StoreExpenseRequest
    participant C as ExpenseController
    participant D as TransactionData
    participant S as TransactionService
    participant Rp as EloquentTransactionRepository
    participant M as Transaction model
    participant DB as Database

    U->>R: POST /expenses (amount, category, nepali_date, …, _token)
    R->>R: web group: session, CSRF check
    R->>R: auth, verified
    R->>FR: resolve & validate
    alt validation fails
        FR-->>U: 302 back + errors in session (old input kept)
    end
    FR->>C: store(request)
    C->>D: TransactionData::fromRequest(request, Expense)
    Note over D,S: parses BS date → NepaliDate<br/>drops remittance fields unless category = remittance
    C->>S: record(user, data)
    S->>Rp: create(user, data)
    Rp->>M: user->transactions()->create([... , household_id])
    M->>DB: INSERT (nepali_date '2083-06-07', english_date '2026-09-23')
    C-->>U: 302 → /dashboard with flash "Expense added."
```

Read requests follow the same path without the Form Request. For example, `GET /dashboard` goes `DashboardController` → `DashboardService::summaryFor()` → `DashboardSummary` → `dashboard.blade.php`.

## Data flow: dates

Dates are the most important cross-cutting data flow in the system.

```mermaid
flowchart LR
    Picker["Alpine nepaliDatePicker<br/>(mirrors server converter;<br/>shows live AD preview)"]
    Form["nepali_date = '2083-06-07'"]
    Rule["ValidNepaliDate rule"]
    VO["NepaliDate value object"]
    Conv["NepaliDateConverter<br/>(day count from epoch<br/>BS 2000-01-01 = AD 1943-04-14)"]
    Row[("transactions<br/>nepali_date VARCHAR(10)<br/>english_date DATE")]
    Q["Range queries,<br/>sorting, grouping"]
    View["Display: 'असोज ७, २०८३'"]

    Picker --> Form --> Rule --> VO
    VO -- "toStorageString()" --> Row
    VO -- "toAd()" --> Conv -- "english_date" --> Row
    Row -- "english_date" --> Q
    Row -- "NepaliDateCast" --> VO -- "toNepaliString()" --> View
```

- The browser receives the same month-length table as the server (`NepaliDateConverter::calendarTable()`, injected with `Js::from()` in `components/form/nepali-date.blade.php`). The picker can therefore show the AD equivalent without a round trip.
- "Today" is always resolved in `Asia/Kathmandu` (`NepaliDate::today()`), whatever `APP_TIMEZONE` is set to (the config uses `UTC`).
- Month and fiscal-year boundaries are computed in BS and then converted to AD ranges for SQL. See [Business Logic → Date ranges](08-business-logic.md#date-ranges).

## Module interactions and data ownership

| Module | Owns tables | Scope of visibility | Reads from |
| --- | --- | --- | --- |
| Transactions | `transactions`, `quick_add_shortcuts` | Transactions: **household** if the user is in one, else personal. Shortcuts: personal | Recurring (to exclude covered spends from quick add) |
| Budgets | `budgets` | **Household** if in one, else personal | Transactions (spending totals) |
| Recurring | `recurring_rules` | Personal | Writes to `transactions` on confirm |
| Debts | `debts`, `debt_repayments` | Personal | n/a |
| Goals | `savings_goals`, `savings_contributions` | Personal | n/a |
| Reports | none (read-only) | Same as transactions | Transactions |
| Households | `households`, `users.household_id/role` | n/a | n/a |
| Dashboard | none (read-only) | n/a | All of the above |

## External service integrations

| Integration | Status |
| --- | --- |
| Mail (password reset, email verification) | Configured through Laravel Mail. Default `MAIL_MAILER=log` writes emails to the log. No real provider is configured |
| Web fonts | `fonts.bunny.net` (client-side only) |
| Payment providers (eSewa, Khalti, connectIPS) | **Not integrated.** These are labels on the `payment_method` enum only |
| Queue workers | Queue is configured (`QUEUE_CONNECTION=database`), but no application jobs are dispatched |
| Scheduler | Not used. `routes/console.php` contains only the default `inspire` command |
