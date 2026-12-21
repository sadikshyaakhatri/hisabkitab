<?php

declare(strict_types=1);

namespace App\Http\Requests\Budgets;

use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Support\NepaliDate\NepaliDateConverter;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreBudgetRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $spendingCategories = array_map(
            static fn (TransactionCategory $category): string => $category->value,
            TransactionCategory::forType(TransactionType::Expense),
        );

        return [
            'year' => ['required', 'integer', 'min:' . NepaliDateConverter::minYear(), 'max:' . NepaliDateConverter::maxYear()],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'amount' => ['required', 'numeric', 'gte:0', 'max:99999999.99'],
            'category' => ['nullable', Rule::in($spendingCategories)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Please enter a budget amount.',
            'amount.numeric' => 'The budget should be a number.',
            'amount.gte' => 'The budget cannot be negative.',
        ];
    }
}
