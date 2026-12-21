<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Budgets\Services\BudgetService;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BudgetTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_sets_and_updates_the_monthly_budget(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/budget', ['year' => 2083, 'month' => 6, 'amount' => 30000])
            ->assertRedirect(route('budgets.index', ['year' => 2083, 'month' => 6]));

        $this->assertSame('30000.00', $user->budgets()->sole()->amount);

        $this->actingAs($user)->post('/budget', ['year' => 2083, 'month' => 6, 'amount' => 25000]);

        // Re-saving the same month replaces the figure instead of adding a row.
        $this->assertSame(1, $user->budgets()->count());
        $this->assertSame('25000.00', $user->budgets()->sole()->amount);
    }

    public function test_it_sets_and_removes_a_category_budget(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/budget', [
            'year' => 2083, 'month' => 6, 'amount' => 8000, 'category' => 'food',
        ]);

        $this->assertSame('8000.00', $user->budgets()->whereNotNull('category')->sole()->amount);

        $this->actingAs($user)->post('/budget', [
            'year' => 2083, 'month' => 6, 'amount' => 0, 'category' => 'food',
        ]);

        $this->assertSame(0, $user->budgets()->whereNotNull('category')->count());
    }

    public function test_it_rejects_a_category_budget_for_an_income_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/budget', ['year' => 2083, 'month' => 6, 'amount' => 5000, 'category' => 'salary'])
            ->assertSessionHasErrors('category');
    }

    public function test_progress_counts_only_spending_inside_the_nepali_month(): void
    {
        $user = User::factory()->create();

        $user->budgets()->create(['year' => 2083, 'month' => 6, 'category' => null, 'amount' => 10000]);

        // Asoj 2083 runs 2026-09-17 to 2026-10-17.
        Transaction::factory()->for($user)->create([
            'type' => 'expense', 'amount' => 3000, 'category' => 'food',
            'nepali_date' => '2083-06-07', 'english_date' => '2026-09-23',
        ]);

        // Previous month, must not count.
        Transaction::factory()->for($user)->create([
            'type' => 'expense', 'amount' => 5000, 'category' => 'food',
            'nepali_date' => '2083-05-10', 'english_date' => '2026-08-26',
        ]);

        // Income must not count towards spending.
        Transaction::factory()->for($user)->create([
            'type' => 'income', 'amount' => 20000, 'category' => 'salary',
            'nepali_date' => '2083-06-01', 'english_date' => '2026-09-17',
        ]);

        $progress = app(BudgetService::class)->overallProgress($user, 2083, 6);

        $this->assertSame(3000.0, $progress->spent);
        $this->assertSame(7000.0, $progress->remaining());
        $this->assertSame(30.0, $progress->percentage());
        $this->assertFalse($progress->isOverspent());
    }

    public function test_progress_reports_overspending_but_caps_the_bar(): void
    {
        $user = User::factory()->create();

        $user->budgets()->create(['year' => 2083, 'month' => 6, 'category' => null, 'amount' => 1000]);

        Transaction::factory()->for($user)->create([
            'type' => 'expense', 'amount' => 1500, 'category' => 'food',
            'nepali_date' => '2083-06-07', 'english_date' => '2026-09-23',
        ]);

        $progress = app(BudgetService::class)->overallProgress($user, 2083, 6);

        $this->assertTrue($progress->isOverspent());
        $this->assertSame(-500.0, $progress->remaining());
        $this->assertSame(150.0, $progress->rawPercentage());
        $this->assertSame(100.0, $progress->percentage());
    }

    public function test_budgets_are_scoped_to_their_owner(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $other->budgets()->create(['year' => 2083, 'month' => 6, 'category' => null, 'amount' => 99999]);

        $this->assertNull(app(BudgetService::class)->overallProgress($user, 2083, 6));
    }
}
