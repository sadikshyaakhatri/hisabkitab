<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * A one-tap expense: the category and amount come from a suggestion chip,
 * and the date is always today.
 */
final class QuickAddRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $categories = array_map(
            static fn (TransactionCategory $category): string => $category->value,
            TransactionCategory::forType(TransactionType::Expense),
        );

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'category' => ['required', Rule::in($categories)],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function category(): TransactionCategory
    {
        return TransactionCategory::from((string) $this->validated('category'));
    }

    public function amount(): float
    {
        return (float) $this->validated('amount');
    }

    public function description(): ?string
    {
        $description = $this->validated('description');

        if (! is_string($description)) {
            return null;
        }

        $trimmed = trim($description);

        return $trimmed === '' ? null : $trimmed;
    }
}
