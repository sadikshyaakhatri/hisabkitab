<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Dashboard\Services\DashboardService;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_totals_income_expenses_and_balance(): void
    {
        $user = User::factory()->create();
        $today = NepaliDate::today();

        Transaction::factory()->for($user)->on($today)->create([
            'type' => 'income', 'amount' => 45000, 'category' => 'salary',
        ]);

        Transaction::factory()->for($user)->on($today)->create([
            'type' => 'expense', 'amount' => 18500, 'category' => 'food',
        ]);

        $summary = app(DashboardService::class)->summaryFor($user);

        $this->assertSame(45000.0, $summary->totalIncome);
        $this->assertSame(18500.0, $summary->totalExpenses);
        $this->assertSame(26500.0, $summary->balance());
        $this->assertSame(18500.0, $summary->thisMonthSpending);
    }

    public function test_the_spending_breakdown_percentages_are_relative_to_the_month_total(): void
    {
        $user = User::factory()->create();
        $today = NepaliDate::today();

        Transaction::factory()->for($user)->on($today)->create([
            'type' => 'expense', 'amount' => 750, 'category' => 'food',
        ]);

        Transaction::factory()->for($user)->on($today)->create([
            'type' => 'expense', 'amount' => 250, 'category' => 'coffee',
        ]);

        $summary = app(DashboardService::class)->summaryFor($user);

        $this->assertCount(2, $summary->spendingBreakdown);
        $this->assertSame('food', $summary->spendingBreakdown[0]->category->value);
        $this->assertSame(75.0, $summary->spendingBreakdown[0]->percentage);
        $this->assertSame(25.0, $summary->spendingBreakdown[1]->percentage);
    }

    public function test_it_shows_empty_states_for_a_new_account(): void
    {
        $user = User::factory()->create();

        $summary = app(DashboardService::class)->summaryFor($user);

        $this->assertSame(0.0, $summary->totalIncome);
        $this->assertSame(0.0, $summary->balance());
        $this->assertFalse($summary->hasTransactions());
        $this->assertFalse($summary->hasSpendingBreakdown());
        $this->assertNull($summary->budgetProgress);

        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee('No transactions yet');
    }

    public function test_totals_ignore_other_users(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Transaction::factory()->for($other)->on(NepaliDate::today())->create([
            'type' => 'income', 'amount' => 99999, 'category' => 'salary',
        ]);

        $this->assertSame(0.0, app(DashboardService::class)->summaryFor($user)->totalIncome);
    }

    public function test_the_dashboard_shows_todays_nepali_date(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee(NepaliDate::today()->toNepaliString());
    }
}
