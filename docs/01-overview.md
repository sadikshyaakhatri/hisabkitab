# 1. Project Overview

## Introduction

**HisabKitab** ("हिसाबकिताब", roughly *accounts / bookkeeping*) is a personal and household budgeting web application built for people in Nepal. It is a server-rendered Laravel 13 application. Every date the user enters or sees is in the **Bikram Sambat (BS)** calendar, and yearly reporting follows **Nepal's fiscal year** (Shrawan–Asar) instead of the Gregorian or BS calendar year.

## Problem statement

Most budgeting apps assume the Gregorian calendar, a January–December year, card-centric payments and individual-only use. That fits poorly in Nepal:

| Gap in typical apps | Reality in Nepal |
| --- | --- |
| Gregorian dates and months | Salaries, rent, bills and festivals all run on Bikram Sambat months, which vary from 29 to 32 days |
| Calendar-year reports | The tax and business year runs Shrawan 1 to the end of Asar |
| Card / bank-centric payment tracking | Cash and local wallets dominate: eSewa, Khalti, connectIPS |
| Loans treated as income/expense | Informal lending between friends and family (*सापटी*) is common, and counting it as spending distorts the budget |
| Remittance as generic income | Remittance from abroad is a major household income source and is worth tagging with sender and source currency |
| Single-user only | Couples and families often share one budget |

## Objectives

1. Record income and expenses against Nepali dates, while sorting, filtering and aggregating reliably.
2. Give users an at-a-glance monthly picture: income, spending, balance, budget usage, and a daily "safe to spend" figure.
3. Support Nepal-specific money habits: wallets, remittance, informal lending, and festival saving.
4. Allow a small household to share one ledger and budget.
5. Keep data entry fast. One-tap "quick add" chips cover habitual small spends.

## Proposed solution

A Laravel monolith with a **domain-oriented application layer** (`app/Domain/*`). Each business area has its own Models, DTOs, Repositories and Services. A dedicated **Nepali date subsystem** (`app/Support/NepaliDate/`) converts between BS and AD using a month-length reference table. Every dated row stores **both** dates: the BS date for display and the AD date for querying.

## Main features (implemented)

| Feature | Description | Entry point |
| --- | --- | --- |
| Dashboard | Month's income/expense/balance, change vs last month, spending breakdown, budget bar, safe-to-spend per day, due recurring items, logging streak, last month "under budget" win, debts summary, active goals, quick-add chips | `DashboardController`, `DashboardService` |
| Income & expenses | Separate entry forms with type-specific categories, BS date picker with live AD preview, optional payment method and remittance details | `IncomeController`, `ExpenseController` |
| Transaction ledger | Paginated list with filters (type, category, BS month, fiscal year, payment method, text search); edit, delete, CSV export | `TransactionController` |
| Budgets | An overall monthly limit plus optional per-category limits per BS month, with progress and overspend states | `BudgetController`, `BudgetService` |
| Recurring items | Monthly rules (rent, salary, internet) that become "due" on their BS day and are **confirmed or skipped** by the user, never auto-posted | `RecurringController`, `RecurringService` |
| Quick add | One-tap expense chips built from pinned shortcuts, then learned habits, then starter defaults; pin, rename, reorder, hide | `QuickAddController`, `QuickAddService` |
| Lend / borrow (*सापटी*) | Track money lent or borrowed, partial repayments and settlement, kept **outside** income and expense totals | `DebtController`, `DebtService` |
| Savings goals | Dated targets (Dashain, Tihar, a wedding) with a months-left countdown and a per-month amount to set aside | `GoalController`, `GoalService` |
| Fiscal-year reports | Income, expenses, balance, category breakdown, month-by-month bars and payment-method split for a Nepali fiscal year | `ReportController`, `ReportService` |
| Households | Create or join a household with a 6-character code; members share the transaction ledger and budgets | `HouseholdController`, `HouseholdService` |
| Account | Registration, login, password reset, profile and password update, account deletion (Laravel Breeze) | `app/Http/Controllers/Auth/*`, `ProfileController` |

## Scope

**In scope:** single-currency (NPR) personal and household budgeting, served as a browser-based web app.

**Out of scope (not implemented):**
- Public JSON API or mobile client
- Multi-currency accounting or exchange rates (remittance currency is a display label only)
- Bank or wallet statement import
- Notifications or reminders (email, SMS or push)
- Sharing debts, goals, recurring rules or quick-add shortcuts within a household (these stay personal)

## Target users and use cases

| User | Typical use case |
| --- | --- |
| Salaried individual | Track monthly salary vs spending in BS months; set a monthly budget; see the daily safe-to-spend figure |
| Student / young professional | Log small habitual spends (*chiya*, tempo, *khaja*) with one tap |
| Remittance-receiving household | Tag incoming remittance with sender and source currency |
| Couple / family | Share one ledger and budget through a household |
| Freelancer / small-business owner | View totals for the Nepali fiscal year; export to CSV |
| Anyone lending informally | Keep track of who owes whom without distorting the budget |
