<?php

declare(strict_types=1);

namespace App\Domain\Goals\Models;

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
 * @property string $name
 * @property string $target_amount
 * @property NepaliDate $target_nepali_date
 * @property \Illuminate\Support\Carbon $target_english_date
 */
final class SavingsGoal extends Model
{
    protected $fillable = [
        'name',
        'target_amount',
        'target_nepali_date',
        'target_english_date',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<SavingsContribution, $this> */
    public function contributions(): HasMany
    {
        return $this->hasMany(SavingsContribution::class);
    }

    /** Named to avoid clashing with Eloquent's static saved() event hook. */
    public function savedAmount(): float
    {
        return (float) $this->contributions->sum(
            static fn (SavingsContribution $c): float => (float) $c->amount,
        );
    }

    public function remaining(): float
    {
        return max(0.0, (float) $this->target_amount - $this->savedAmount());
    }

    public function isReached(): bool
    {
        return $this->remaining() <= 0.0;
    }

    public function percentage(): float
    {
        $target = (float) $this->target_amount;

        if ($target <= 0.0) {
            return 100.0;
        }

        return min(100.0, round($this->savedAmount() / $target * 100, 1));
    }

    /** @param Builder<SavingsGoal> $query */
    public function scopeSoonestFirst(Builder $query): void
    {
        $query->orderBy('target_english_date');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'target_amount' => 'decimal:2',
            'target_nepali_date' => NepaliDateCast::class,
            'target_english_date' => 'date',
        ];
    }
}
