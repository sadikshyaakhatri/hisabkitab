<?php

declare(strict_types=1);

namespace App\Http\Requests\Transactions;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use App\Support\NepaliDate\Rules\ValidNepaliDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Shared validation for recording and editing a transaction.
 *
 * The transaction type comes from the route, not the payload, so the
 * category list can be narrowed to the ones that belong to that type.
 */
abstract class TransactionRequest extends FormRequest
{
    abstract protected function transactionType(): TransactionType;

    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $categories = array_map(
            static fn (TransactionCategory $category): string => $category->value,
            TransactionCategory::forType($this->transactionType()),
        );

        return [
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'category' => ['required', Rule::in($categories)],
            'nepali_date' => ['required', 'string', new ValidNepaliDate()],
            'description' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'remittance_sender' => ['nullable', 'string', 'max:80'],
            'remittance_source_currency' => ['nullable', 'string', 'max:8'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Please enter an amount.',
            'amount.numeric' => 'The amount should be a number.',
            'amount.gt' => 'The amount needs to be more than zero.',
            'category.required' => 'Please choose a category.',
            'category.in' => 'Please choose a category from the list.',
            'nepali_date.required' => 'Please pick a date.',
        ];
    }
}
