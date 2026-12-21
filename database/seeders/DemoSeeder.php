<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Budgets\Models\Budget;
use App\Domain\Debts\Enums\DebtDirection;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateConverter;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Creates a demo account with a month of realistic transactions so the
 * dashboard, charts and budget bars have something to show right away.
 */
final class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'demo@hisabkitab.test'],
            ['name' => 'Sadikshya', 'password' => Hash::make('password')],
        );

        $user->transactions()->delete();
        $user->budgets()->delete();
        $user->recurringRules()->delete();
        $user->quickAddShortcuts()->delete();
        $user->debts()->delete();
        $user->savingsGoals()->delete();

        $today = NepaliDate::today();

        foreach ($this->transactionsFor($today) as $row) {
            [$day, $type, $category, $amount, $description] = $row;

            $date = new NepaliDate($today->year, $today->month, min($day, NepaliDateConverter::daysInMonth($today->year, $today->month)));

            Transaction::create([
                'user_id' => $user->id,
                'type' => $type->value,
                'amount' => $amount,
                'category' => $category->value,
                'description' => $description,
                'payment_method' => $this->methodFor($category)->value,
                'nepali_date' => $date->toStorageString(),
                'english_date' => $date->toAd()->format('Y-m-d'),
            ]);
        }

        // Last month, finished a little under the 30,000 budget.
        $lastMonthStart = $today->previousMonth();

        foreach ($this->lastMonthTransactions() as [$day, $category, $amount, $description]) {
            $date = new NepaliDate(
                $lastMonthStart->year,
                $lastMonthStart->month,
                min($day, NepaliDateConverter::daysInMonth($lastMonthStart->year, $lastMonthStart->month)),
            );

            Transaction::create([
                'user_id' => $user->id,
                'type' => TransactionType::Expense->value,
                'amount' => $amount,
                'category' => $category->value,
                'description' => $description,
                'payment_method' => $this->methodFor($category)->value,
                'nepali_date' => $date->toStorageString(),
                'english_date' => $date->toAd()->format('Y-m-d'),
            ]);
        }

        // A couple of monthly bills. Rent's day has already passed, so it
        // shows up as due on the dashboard; the salary lands later.
        RecurringRule::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense->value,
            'amount' => 4500,
            'category' => TransactionCategory::Bills->value,
            'description' => 'Room rent',
            'payment_method' => PaymentMethod::Cash->value,
            'day_of_month' => 3,
            'is_active' => true,
        ]);

        RecurringRule::create([
            'user_id' => $user->id,
            'type' => TransactionType::Expense->value,
            'amount' => 1200,
            'category' => TransactionCategory::Bills->value,
            'description' => 'Internet',
            'payment_method' => PaymentMethod::Esewa->value,
            'day_of_month' => 5,
            'is_active' => true,
        ]);

        RecurringRule::create([
            'user_id' => $user->id,
            'type' => TransactionType::Income->value,
            'amount' => 45000,
            'category' => TransactionCategory::Salary->value,
            'description' => 'Monthly salary',
            'payment_method' => PaymentMethod::Bank->value,
            'day_of_month' => 25,
            'is_active' => true,
        ]);

        // सापटी — one lent out and partly repaid, one still owed.
        $lent = $user->debts()->create([
            'person' => 'Sita',
            'direction' => DebtDirection::Lent->value,
            'amount' => 5000,
            'description' => 'Emergency, will return after salary',
            'nepali_date' => (new NepaliDate($today->year, $today->month, 2))->toStorageString(),
            'english_date' => (new NepaliDate($today->year, $today->month, 2))->toAd()->format('Y-m-d'),
        ]);

        $lent->repayments()->create([
            'amount' => 2000,
            'nepali_date' => (new NepaliDate($today->year, $today->month, 6))->toStorageString(),
            'english_date' => (new NepaliDate($today->year, $today->month, 6))->toAd()->format('Y-m-d'),
        ]);

        $user->debts()->create([
            'person' => 'Dai',
            'direction' => DebtDirection::Borrowed->value,
            'amount' => 3000,
            'description' => 'Laptop repair',
            'nepali_date' => (new NepaliDate($today->year, $today->month, 4))->toStorageString(),
            'english_date' => (new NepaliDate($today->year, $today->month, 4))->toAd()->format('Y-m-d'),
        ]);

        // A festival fund, part saved. Date is illustrative — real festival
        // dates are published each year, so the user sets their own.
        $dashain = $user->savingsGoals()->create([
            'name' => 'Dashain',
            'target_amount' => 25000,
            'target_nepali_date' => (new NepaliDate($today->year, 7, 1))->toStorageString(),
            'target_english_date' => (new NepaliDate($today->year, 7, 1))->toAd()->format('Y-m-d'),
        ]);

        $dashain->contributions()->create([
            'amount' => 6000,
            'nepali_date' => (new NepaliDate($today->year, $today->month, 1))->toStorageString(),
            'english_date' => (new NepaliDate($today->year, $today->month, 1))->toAd()->format('Y-m-d'),
        ]);

        Budget::create([
            'user_id' => $user->id,
            'year' => $today->year,
            'month' => $today->month,
            'category' => null,
            'amount' => 30000,
        ]);

        // Last month's budget, finished under — the dashboard shows this win.
        $lastMonth = $today->previousMonth();

        Budget::create([
            'user_id' => $user->id,
            'year' => $lastMonth->year,
            'month' => $lastMonth->month,
            'category' => null,
            'amount' => 30000,
        ]);

        Budget::create([
            'user_id' => $user->id,
            'year' => $today->year,
            'month' => $today->month,
            'category' => TransactionCategory::Food->value,
            'amount' => 8000,
        ]);

        Budget::create([
            'user_id' => $user->id,
            'year' => $today->year,
            'month' => $today->month,
            'category' => TransactionCategory::Coffee->value,
            'amount' => 1500,
        ]);
    }

    /** A plausible way each kind of spend gets paid for in Nepal. */
    private function methodFor(TransactionCategory $category): PaymentMethod
    {
        return match ($category) {
            TransactionCategory::Bills => PaymentMethod::Esewa,
            TransactionCategory::Shopping => PaymentMethod::Khalti,
            TransactionCategory::Entertainment => PaymentMethod::Khalti,
            TransactionCategory::Education => PaymentMethod::Bank,
            TransactionCategory::Salary, TransactionCategory::Freelance => PaymentMethod::Bank,
            TransactionCategory::Gift => PaymentMethod::Cash,
            default => PaymentMethod::Cash,
        };
    }

    /**
     * Last month's spending — 27,600 against a 30,000 budget, so the month
     * closed 2,400 under.
     *
     * @return array<int, array{int, TransactionCategory, int, string}>
     */
    private function lastMonthTransactions(): array
    {
        return [
            [3, TransactionCategory::Bills, 4500, 'Room rent'],
            [5, TransactionCategory::Bills, 1200, 'Internet'],
            [6, TransactionCategory::Food, 3800, 'Groceries'],
            [9, TransactionCategory::Shopping, 4200, 'Festival clothes'],
            [12, TransactionCategory::Transportation, 1800, 'Monthly travel'],
            [15, TransactionCategory::Health, 2600, 'Dentist'],
            [18, TransactionCategory::Food, 3100, 'Eating out'],
            [21, TransactionCategory::Education, 2400, 'Course fee'],
            [24, TransactionCategory::Entertainment, 1500, 'Concert'],
            [27, TransactionCategory::Coffee, 900, 'Coffee runs'],
            [29, TransactionCategory::Shopping, 1600, 'Household bits'],
        ];
    }

    /** @return array<int, array{int, TransactionType, TransactionCategory, int, ?string}> */
    private function transactionsFor(NepaliDate $today): array
    {
        return [
            [1, TransactionType::Income, TransactionCategory::Salary, 45000, 'Monthly salary'],
            [3, TransactionType::Expense, TransactionCategory::Bills, 4500, 'Room rent share'],
            [3, TransactionType::Expense, TransactionCategory::Food, 450, 'Momo with friends'],
            [4, TransactionType::Expense, TransactionCategory::Transportation, 200, 'Bus to Patan'],
            [5, TransactionType::Expense, TransactionCategory::Shopping, 1200, 'Kurta for Dashain'],
            [5, TransactionType::Income, TransactionCategory::Freelance, 5000, 'Logo design'],
            [6, TransactionType::Expense, TransactionCategory::Food, 680, 'Groceries'],
            [6, TransactionType::Expense, TransactionCategory::Health, 900, 'Pharmacy'],
            [7, TransactionType::Expense, TransactionCategory::Education, 1500, 'Online course'],
            [7, TransactionType::Expense, TransactionCategory::Entertainment, 500, 'Movie night'],

            // Small repeated spends — these are what the quick-add chips surface.
            [1, TransactionType::Expense, TransactionCategory::Coffee, 30, 'Chiya'],
            [2, TransactionType::Expense, TransactionCategory::Coffee, 30, 'Chiya'],
            [3, TransactionType::Expense, TransactionCategory::Coffee, 30, 'Chiya'],
            [5, TransactionType::Expense, TransactionCategory::Coffee, 30, 'Chiya'],
            [6, TransactionType::Expense, TransactionCategory::Coffee, 30, 'Chiya'],
            [2, TransactionType::Expense, TransactionCategory::Transportation, 25, 'Tempo'],
            [4, TransactionType::Expense, TransactionCategory::Transportation, 25, 'Tempo'],
            [6, TransactionType::Expense, TransactionCategory::Transportation, 25, 'Tempo'],
            [7, TransactionType::Expense, TransactionCategory::Transportation, 25, 'Tempo'],
            [2, TransactionType::Expense, TransactionCategory::Food, 100, 'Khaja'],
            [4, TransactionType::Expense, TransactionCategory::Food, 100, 'Khaja'],
            [7, TransactionType::Expense, TransactionCategory::Food, 100, 'Khaja'],
        ];
    }
}
