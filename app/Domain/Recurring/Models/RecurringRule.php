<?php

declare(strict_types=1);

namespace App\Domain\Recurring\Models;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Domain\Transactions\Models\Transaction;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateConverter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property int $user_id
 * @property TransactionType $type
 * @property string $amount
 * @property TransactionCategory $category
 * @property string|null $description
 * @property PaymentMethod|null $payment_method
 * @property int $day_of_month
 * @property bool $is_active
 * @property int|null $skipped_year
 * @property int|null $skipped_month
 */
final class RecurringRule extends Model
{
    protected $fillable = [
        'type',
        'amount',
        'category',
        'description',
        'payment_method',
        'day_of_month',
        'is_active',
        'skipped_year',
        'skipped_month',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Transaction, $this> */
    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    /**
     * The date this rule falls on in a given Nepali month, clamped to the
     * month's length — Nepali months run 29 to 32 days, so day 32 is the last
     * day in a shorter month rather than an error.
     */
    public function dateIn(int $year, int $month): NepaliDate
    {
        $daysInMonth = NepaliDateConverter::daysInMonth($year, $month);

        return new NepaliDate($year, $month, min($this->day_of_month, $daysInMonth));
    }

    public function isSkippedFor(int $year, int $month): bool
    {
        return $this->skipped_year === $year && $this->skipped_month === $month;
    }

    public function label(): string
    {
        return $this->description ?: $this->category->label();
    }

    /** @param Builder<RecurringRule> $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * Transactions confirmed from this rule outlive it. SQLite unlinks them
     * through its foreign key, but SQL Server can't cascade it.
     */
    protected static function booted(): void
    {
        static::deleting(function (RecurringRule $rule): void {
            DB::table('transactions')->where('recurring_rule_id', $rule->id)->update(['recurring_rule_id' => null]);
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'category' => TransactionCategory::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
