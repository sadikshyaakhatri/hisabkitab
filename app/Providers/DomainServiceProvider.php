<?php

declare(strict_types=1);

namespace App\Providers;

use App\Domain\Budgets\Repositories\BudgetRepository;
use App\Domain\Budgets\Repositories\EloquentBudgetRepository;
use App\Domain\Debts\Repositories\DebtRepository;
use App\Domain\Debts\Repositories\EloquentDebtRepository;
use App\Domain\Goals\Repositories\EloquentGoalRepository;
use App\Domain\Goals\Repositories\GoalRepository;
use App\Domain\Households\Repositories\EloquentHouseholdRepository;
use App\Domain\Households\Repositories\HouseholdRepository;
use App\Domain\Recurring\Repositories\EloquentRecurringRuleRepository;
use App\Domain\Recurring\Repositories\RecurringRuleRepository;
use App\Domain\Transactions\Repositories\EloquentQuickAddShortcutRepository;
use App\Domain\Transactions\Repositories\EloquentTransactionRepository;
use App\Domain\Transactions\Repositories\QuickAddShortcutRepository;
use App\Domain\Transactions\Repositories\TransactionRepository;
use Illuminate\Support\ServiceProvider;

final class DomainServiceProvider extends ServiceProvider
{
    /** @var array<class-string, class-string> */
    public array $bindings = [
        TransactionRepository::class => EloquentTransactionRepository::class,
        BudgetRepository::class => EloquentBudgetRepository::class,
        RecurringRuleRepository::class => EloquentRecurringRuleRepository::class,
        QuickAddShortcutRepository::class => EloquentQuickAddShortcutRepository::class,
        DebtRepository::class => EloquentDebtRepository::class,
        GoalRepository::class => EloquentGoalRepository::class,
        HouseholdRepository::class => EloquentHouseholdRepository::class,
    ];
}
