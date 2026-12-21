<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_records_an_expense_and_stores_both_dates(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/expenses', [
            'amount' => 450,
            'category' => 'food',
            'nepali_date' => '2083-06-07',
            'description' => 'Momo with friends',
        ]);

        $response->assertRedirect(route('dashboard'));
        $response->assertSessionHas('status');

        $transaction = $user->transactions()->sole();

        $this->assertSame('expense', $transaction->type->value);
        $this->assertSame('food', $transaction->category->value);
        $this->assertSame('450.00', $transaction->amount);
        $this->assertSame('2083-06-07', $transaction->nepali_date->toStorageString());
        $this->assertSame('2026-09-23', $transaction->english_date->format('Y-m-d'));
    }

    public function test_it_records_an_income(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/income', [
                'amount' => 45000,
                'category' => 'salary',
                'nepali_date' => '2083-06-01',
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('income', $user->transactions()->sole()->type->value);
    }

    public function test_it_rejects_an_expense_using_an_income_category(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/expenses', [
                'amount' => 100,
                'category' => 'salary',
                'nepali_date' => '2083-06-07',
            ])
            ->assertSessionHasErrors('category');

        $this->assertSame(0, $user->transactions()->count());
    }

    public function test_it_rejects_a_zero_or_negative_amount(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/expenses', ['amount' => 0, 'category' => 'food', 'nepali_date' => '2083-06-07'])
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->post('/expenses', ['amount' => -5, 'category' => 'food', 'nepali_date' => '2083-06-07'])
            ->assertSessionHasErrors('amount');

        $this->assertSame(0, $user->transactions()->count());
    }

    public function test_it_rejects_a_nepali_date_that_does_not_exist(): void
    {
        $user = User::factory()->create();

        // Mangsir 2083 only has 29 days.
        $this->actingAs($user)
            ->post('/expenses', ['amount' => 100, 'category' => 'food', 'nepali_date' => '2083-08-30'])
            ->assertSessionHasErrors('nepali_date');

        $this->assertSame(0, $user->transactions()->count());
    }

    public function test_it_updates_a_transaction_and_recalculates_the_english_date(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->for($user)->expense()->create([
            'nepali_date' => '2083-06-07',
            'english_date' => '2026-09-23',
        ]);

        $this->actingAs($user)
            ->put("/transactions/{$transaction->id}", [
                'amount' => 875,
                'category' => 'coffee',
                'nepali_date' => '2083-06-03',
                'description' => 'Cold brew',
            ])
            ->assertRedirect(route('transactions.index'));

        $transaction->refresh();

        $this->assertSame('875.00', $transaction->amount);
        $this->assertSame('coffee', $transaction->category->value);
        $this->assertSame('2026-09-19', $transaction->english_date->format('Y-m-d'));
    }

    public function test_it_deletes_a_transaction(): void
    {
        $user = User::factory()->create();
        $transaction = Transaction::factory()->for($user)->create();

        $this->actingAs($user)
            ->delete("/transactions/{$transaction->id}")
            ->assertRedirect(route('transactions.index'));

        $this->assertModelMissing($transaction);
    }

    public function test_it_filters_by_type_category_and_nepali_month(): void
    {
        $user = User::factory()->create();

        Transaction::factory()->for($user)->create([
            'type' => 'expense', 'category' => 'food',
            'nepali_date' => '2083-06-07', 'english_date' => '2026-09-23',
        ]);

        Transaction::factory()->for($user)->create([
            'type' => 'income', 'category' => 'salary',
            'nepali_date' => '2083-06-01', 'english_date' => '2026-09-17',
        ]);

        Transaction::factory()->for($user)->create([
            'type' => 'expense', 'category' => 'coffee',
            'nepali_date' => '2083-05-10', 'english_date' => '2026-08-26',
        ]);

        $this->actingAs($user);

        $this->assertCount(2, $this->get('/transactions?type=expense')->viewData('transactions'));
        $this->assertCount(1, $this->get('/transactions?category=food')->viewData('transactions'));
        $this->assertCount(2, $this->get('/transactions?year=2083&month=6')->viewData('transactions'));
        $this->assertCount(1, $this->get('/transactions?year=2083&month=5')->viewData('transactions'));
    }

    public function test_a_user_cannot_touch_another_users_transaction(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $transaction = Transaction::factory()->for($owner)->expense()->create();

        $this->actingAs($intruder);

        $this->get("/transactions/{$transaction->id}/edit")->assertForbidden();
        $this->put("/transactions/{$transaction->id}", [
            'amount' => 1, 'category' => 'food', 'nepali_date' => '2083-06-07',
        ])->assertForbidden();
        $this->delete("/transactions/{$transaction->id}")->assertForbidden();

        $this->assertModelExists($transaction);
    }

    public function test_the_listing_only_shows_the_current_users_transactions(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        Transaction::factory()->for($user)->create(['description' => 'Mine']);
        Transaction::factory()->for($other)->create(['description' => 'Theirs']);

        $response = $this->actingAs($user)->get('/transactions');

        $response->assertSee('Mine');
        $response->assertDontSee('Theirs');
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/transactions')->assertRedirect('/login');
        $this->get('/expenses/add')->assertRedirect('/login');
        $this->get('/budget')->assertRedirect('/login');
    }
}
