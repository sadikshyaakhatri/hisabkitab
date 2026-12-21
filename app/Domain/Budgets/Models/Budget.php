<?php

declare(strict_types=1);

namespace App\Domain\Budgets\Models;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Models\User;
use Database\Factories\BudgetFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A spending limit for one Bikram Sambat month.
 *
 * A null category means the overall budget for that month; otherwise the
 * row limits a single spending category.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $household_id
 * @property int $year
 * @property int $month
 * @property TransactionCategory|null $category
 * @property string $amount
 */
final class Budget extends Model
{
    /** @use HasFactory<BudgetFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id',
        'household_id',
        'year',
        'month',
        'category',
        'amount',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOverall(): bool
    {
        return $this->category === null;
    }

    /** @param Builder<Budget> $query */
    public function scopeForMonth(Builder $query, int $year, int $month): void
    {
        $query->where('year', $year)->where('month', $month);
    }

    /**
     * In a household, one budget row is shared by every member; otherwise
     * a user only ever sees their own, personal-only budget.
     *
     * @param  Builder<Budget>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->household_id !== null) {
            $query->where('household_id', $user->household_id);
        } else {
            $query->where('user_id', $user->id)->whereNull('household_id');
        }
    }

    protected static function newFactory(): BudgetFactory
    {
        return BudgetFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => TransactionCategory::class,
            'amount' => 'decimal:2',
            'year' => 'integer',
            'month' => 'integer',
        ];
    }
}
