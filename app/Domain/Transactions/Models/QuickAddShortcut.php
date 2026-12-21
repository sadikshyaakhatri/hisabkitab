<?php

declare(strict_types=1);

namespace App\Domain\Transactions\Models;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property TransactionCategory $category
 * @property string $amount
 * @property string|null $label
 * @property bool $is_hidden
 * @property int $position
 */
final class QuickAddShortcut extends Model
{
    protected $fillable = [
        'category',
        'amount',
        'label',
        'is_hidden',
        'position',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function displayLabel(): string
    {
        return $this->label ?: $this->category->label();
    }

    /** Pinned shortcuts, in the order the user arranged them. */
    public function scopePinned(Builder $query): void
    {
        $query->where('is_hidden', false)->orderBy('position')->orderBy('id');
    }

    public function scopeHidden(Builder $query): void
    {
        $query->where('is_hidden', true);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'category' => TransactionCategory::class,
            'amount' => 'decimal:2',
            'is_hidden' => 'boolean',
        ];
    }
}
