<?php

declare(strict_types=1);

namespace App\Domain\Goals\Models;

use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Money set aside towards a goal.
 *
 * @property int $id
 * @property int $savings_goal_id
 * @property string $amount
 * @property NepaliDate $nepali_date
 * @property \Illuminate\Support\Carbon $english_date
 */
final class SavingsContribution extends Model
{
    protected $fillable = [
        'amount',
        'nepali_date',
        'english_date',
    ];

    /** @return BelongsTo<SavingsGoal, $this> */
    public function goal(): BelongsTo
    {
        return $this->belongsTo(SavingsGoal::class, 'savings_goal_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'nepali_date' => NepaliDateCast::class,
            'english_date' => 'date',
        ];
    }
}
