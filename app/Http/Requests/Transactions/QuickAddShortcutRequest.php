<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Pinning, renaming or hiding a quick-add shortcut.
 *
 * Quick add records spending only, so the category has to be an expense one.
 */
final class QuickAddShortcutRequest extends FormRequest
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
            'category' => ['required', Rule::in($categories)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'label' => ['nullable', 'string', 'max:40'],
            'is_hidden' => ['nullable', 'boolean'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Please enter an amount.',
            'amount.gt' => 'The amount needs to be more than zero.',
            'category.in' => 'Quick add is for expenses, so pick an expense category.',
            'label.max' => 'Keep the name under 40 characters so it fits on the button.',
        ];
    }
}
