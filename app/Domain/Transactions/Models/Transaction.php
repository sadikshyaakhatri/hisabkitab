<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Models;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateCast;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int|null $household_id
 * @property TransactionType $type
 * @property string $amount
 * @property TransactionCategory $category
 * @property string|null $description
 * @property PaymentMethod|null $payment_method
 * @property string|null $remittance_sender
 * @property string|null $remittance_source_currency
 * @property NepaliDate $nepali_date
 * @property \Illuminate\Support\Carbon $english_date
 */
final class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    protected $fillable = [
        'recurring_rule_id',
        'household_id',
        'type',
        'amount',
        'category',
        'description',
        'payment_method',
        'remittance_sender',
        'remittance_source_currency',
        'nepali_date',
        'english_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isIncome(): bool
    {
        return $this->type === TransactionType::Income;
    }

    public function isRemittance(): bool
    {
        return $this->category === TransactionCategory::Remittance;
    }

    /** @param Builder<Transaction> $query */
    public function scopeOfType(Builder $query, TransactionType $type): void
    {
        $query->where('type', $type->value);
    }

    /** @param Builder<Transaction> $query */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('english_date')->orderByDesc('id');
    }

    /**
     * In a household, everyone in it shares the ledger; otherwise a user
     * only ever sees their own, personal-only rows.
     *
     * @param  Builder<Transaction>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if ($user->household_id !== null) {
            $query->where('household_id', $user->household_id);
        } else {
            $query->where('user_id', $user->id)->whereNull('household_id');
        }
    }

    protected static function newFactory(): TransactionFactory
    {
        return TransactionFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TransactionType::class,
            'category' => TransactionCategory::class,
            'payment_method' => PaymentMethod::class,
            'amount' => 'decimal:2',
            'nepali_date' => NepaliDateCast::class,
            'english_date' => 'date',
        ];
    }
}
