<?php

declare(strict_types=1);

namespace App\Domain\Households\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/**
 * @property int $id
 * @property string $name
 * @property int $owner_id
 * @property string $join_code
 */
final class Household extends Model
{
    protected $fillable = [
        'name',
        'owner_id',
        'join_code',
    ];

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Everyone currently in the household, owner included. */
    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    /**
     * Detach members and rows before the household goes. SQLite does this
     * through its foreign keys, but SQL Server can't cascade them.
     */
    protected static function booted(): void
    {
        static::deleting(function (Household $household): void {
            foreach (['users', 'transactions', 'budgets'] as $table) {
                DB::table($table)->where('household_id', $household->id)->update(['household_id' => null]);
            }
        });
    }
}
