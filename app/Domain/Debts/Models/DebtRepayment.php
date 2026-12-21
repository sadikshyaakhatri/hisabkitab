<?php

declare(strict_types=1);

namespace App\Domain\Debts\Models;

use App\Support\NepaliDate\NepaliDate;
use App\Support\NepaliDate\NepaliDateCast;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A part payment against a debt. Several add up until nothing is outstanding.
 *
 * @property int $id
 * @property int $debt_id
 * @property string $amount
 * @property NepaliDate $nepali_date
 * @property \Illuminate\Support\Carbon $english_date
 */
final class DebtRepayment extends Model
{
    protected $fillable = [
        'amount',
        'nepali_date',
        'english_date',
    ];

    /** @return BelongsTo<Debt, $this> */
    public function debt(): BelongsTo
    {
        return $this->belongsTo(Debt::class);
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
