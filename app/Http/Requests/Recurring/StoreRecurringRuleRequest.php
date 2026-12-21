<?php

declare(strict_types=1);

namespace App\Http\Requests\Recurring;

use App\Domain\Transactions\Enums\PaymentMethod;
use App\Domain\Transactions\Enums\TransactionCategory;
use App\Domain\Transactions\Enums\TransactionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreRecurringRuleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(TransactionType::class)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'category' => ['required', Rule::enum(TransactionCategory::class)],
            // Nepali months run 29-32 days; a later day is clamped to the last.
            'day_of_month' => ['required', 'integer', 'min:1', 'max:32'],
            'description' => ['nullable', 'string', 'max:255'],
            'payment_method' => ['nullable', Rule::enum(PaymentMethod::class)],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'amount.required' => 'Please enter an amount.',
            'amount.gt' => 'The amount needs to be more than zero.',
            'category.required' => 'Please choose a category.',
            'day_of_month.required' => 'Please choose which day of the month this falls on.',
            'day_of_month.max' => 'Nepali months have at most 32 days.',
        ];
    }

    /** Guards against, say, a Salary rule being saved as an expense. */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator): void {
            $type = TransactionType::tryFrom((string) $this->input('type'));
            $category = TransactionCategory::tryFrom((string) $this->input('category'));

            if ($type === null || $category === null) {
                return;
            }

            if ($category->type() !== $type) {
                $validator->errors()->add(
                    'category',
                    sprintf(
                        '%s belongs to %s, not %s.',
                        $category->label(),
                        $category->type()->label(),
                        $type->label(),
                    ),
                );
            }
        });
    }
}
