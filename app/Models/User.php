<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Domain\Budgets\Models\Budget;
use App\Domain\Debts\Models\Debt;
use App\Domain\Goals\Models\SavingsGoal;
use App\Domain\Households\Enums\HouseholdRole;
use App\Domain\Households\Models\Household;
use App\Domain\Recurring\Models\RecurringRule;
use App\Domain\Transactions\Models\QuickAddShortcut;
use App\Domain\Transactions\Models\Transaction;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use Notifiable;

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /** @return HasMany<Budget, $this> */
    public function budgets(): HasMany
    {
        return $this->hasMany(Budget::class);
    }

    /** @return HasMany<RecurringRule, $this> */
    public function recurringRules(): HasMany
    {
        return $this->hasMany(RecurringRule::class);
    }

    /** @return HasMany<QuickAddShortcut, $this> */
    public function quickAddShortcuts(): HasMany
    {
        return $this->hasMany(QuickAddShortcut::class);
    }

    /** @return HasMany<Debt, $this> */
    public function debts(): HasMany
    {
        return $this->hasMany(Debt::class);
    }

    /** @return HasMany<SavingsGoal, $this> */
    public function savingsGoals(): HasMany
    {
        return $this->hasMany(SavingsGoal::class);
    }

    /** @return BelongsTo<Household, $this> */
    public function household(): BelongsTo
    {
        return $this->belongsTo(Household::class);
    }

    public function isInHousehold(): bool
    {
        return $this->household_id !== null;
    }

    public function isHouseholdOwner(): bool
    {
        return $this->household_role === HouseholdRole::Owner->value;
    }

    /** First name only, for the dashboard greeting. */
    public function firstName(): string
    {
        return explode(' ', trim($this->name))[0];
    }

    /**
     * Delete owned households through the model so other members are
     * detached first; the database cascade alone can't on SQL Server.
     */
    protected static function booted(): void
    {
        static::deleting(function (User $user): void {
            Household::where('owner_id', $user->id)->get()->each->delete();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
