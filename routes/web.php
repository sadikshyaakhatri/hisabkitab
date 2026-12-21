<?php

declare(strict_types=1);

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebtController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\HouseholdController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuickAddController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RecurringController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('welcome');

Route::middleware(['auth', 'verified'])->group(function (): void {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/income/add', [IncomeController::class, 'create'])->name('income.create');
    Route::post('/income', [IncomeController::class, 'store'])->name('income.store');

    Route::get('/expenses/add', [ExpenseController::class, 'create'])->name('expenses.create');
    Route::post('/expenses', [ExpenseController::class, 'store'])->name('expenses.store');

    Route::get('/quick-add', [QuickAddController::class, 'index'])->name('quick-add.index');
    Route::post('/quick-add/record', [QuickAddController::class, 'record'])->name('quick-add.record');
    Route::post('/quick-add/shortcuts', [QuickAddController::class, 'store'])->name('quick-add.shortcuts.store');
    Route::patch('/quick-add/shortcuts/{shortcut}', [QuickAddController::class, 'update'])->name('quick-add.shortcuts.update');
    Route::post('/quick-add/shortcuts/{shortcut}/move', [QuickAddController::class, 'move'])->name('quick-add.shortcuts.move');
    Route::delete('/quick-add/shortcuts/{shortcut}', [QuickAddController::class, 'destroy'])->name('quick-add.shortcuts.destroy');

    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/export', [TransactionController::class, 'export'])->name('transactions.export');
    Route::get('/transactions/{transaction}/edit', [TransactionController::class, 'edit'])->name('transactions.edit');
    Route::put('/transactions/{transaction}', [TransactionController::class, 'update'])->name('transactions.update');
    Route::delete('/transactions/{transaction}', [TransactionController::class, 'destroy'])->name('transactions.destroy');

    Route::get('/budget', [BudgetController::class, 'index'])->name('budgets.index');
    Route::post('/budget', [BudgetController::class, 'store'])->name('budgets.store');

    Route::get('/reports', ReportController::class)->name('reports.index');

    Route::get('/lend-borrow', [DebtController::class, 'index'])->name('debts.index');
    Route::post('/lend-borrow', [DebtController::class, 'store'])->name('debts.store');
    Route::post('/lend-borrow/{debt}/repay', [DebtController::class, 'repay'])->name('debts.repay');
    Route::post('/lend-borrow/{debt}/settle', [DebtController::class, 'settle'])->name('debts.settle');
    Route::delete('/lend-borrow/{debt}', [DebtController::class, 'destroy'])->name('debts.destroy');

    Route::get('/goals', [GoalController::class, 'index'])->name('goals.index');
    Route::post('/goals', [GoalController::class, 'store'])->name('goals.store');
    Route::post('/goals/{goal}/contribute', [GoalController::class, 'contribute'])->name('goals.contribute');
    Route::delete('/goals/{goal}', [GoalController::class, 'destroy'])->name('goals.destroy');

    Route::get('/recurring', [RecurringController::class, 'index'])->name('recurring.index');
    Route::post('/recurring', [RecurringController::class, 'store'])->name('recurring.store');
    Route::post('/recurring/{rule}/confirm', [RecurringController::class, 'confirm'])->name('recurring.confirm');
    Route::post('/recurring/{rule}/skip', [RecurringController::class, 'skip'])->name('recurring.skip');
    Route::patch('/recurring/{rule}/toggle', [RecurringController::class, 'toggle'])->name('recurring.toggle');
    Route::delete('/recurring/{rule}', [RecurringController::class, 'destroy'])->name('recurring.destroy');

    Route::get('/household', [HouseholdController::class, 'index'])->name('household.index');

    Route::redirect('/household/join', '/household');
    Route::redirect('/household/leave', '/household');

    Route::post('/household', [HouseholdController::class, 'store'])->name('household.store');
    Route::post('/household/join', [HouseholdController::class, 'join'])->name('household.join');
    Route::post('/household/leave', [HouseholdController::class, 'leave'])->name('household.leave');
    Route::delete('/household/members/{member}', [HouseholdController::class, 'removeMember'])->name('household.members.destroy');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/settings', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/settings', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/settings', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
