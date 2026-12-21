<?php

declare(strict_types=1);

namespace App\Domain\Debts\Models;

use App\Domain\Debts\Enums\DebtDirection;
use App\Models\User;
use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateCast;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $person
 * @property DebtDirection $direction
 * @property string $amount
 * @property string|null $description
 * @property NepaliDate $nepali_date
 * @property \Illuminate\Support\Carbon $english_date
 */
final class Debt extends Model
{
    protected $fillable = [
        'person',
        'direction',
        'amount',
        'description',
        'nepali_date',
        'english_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<DebtRepayment, $this> */
    public function repayments(): HasMany
    {
        return $this->hasMany(DebtRepayment::class);
    }

    public function repaid(): float
    {
        return (float) $this->repayments->sum(
            static fn (DebtRepayment $repayment): float => (float) $repayment->amount,
        );
    }

    public function outstanding(): float
    {
        return max(0.0, (float) $this->amount - $this->repaid());
    }

    /** Settled once the repayments cover the principal — no separate flag to drift. */
    public function isSettled(): bool
    {
        return $this->outstanding() <= 0.0;
    }

    public function isPartlyRepaid(): bool
    {
        return ! $this->isSettled() && $this->repaid() > 0.0;
    }

    public function percentageRepaid(): float
    {
        $principal = (float) $this->amount;

        if ($principal <= 0.0) {
            return 100.0;
        }

        return min(100.0, round($this->repaid() / $principal * 100, 1));
    }

    /** @param Builder<Debt> $query */
    public function scopeOfDirection(Builder $query, DebtDirection $direction): void
    {
        $query->where('direction', $direction->value);
    }

    /** @param Builder<Debt> $query */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc('english_date')->orderByDesc('id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'direction' => DebtDirection::class,
            'amount' => 'decimal:2',
            'nepali_date' => NepaliDateCast::class,
            'english_date' => 'date',
        ];
    }
}
