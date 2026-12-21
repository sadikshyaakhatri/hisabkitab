<?php

declare(strict_types=1);

namespace App\Http\Requests\Debts;

use App\Domain\Debts\Enums\DebtDirection;
use App\Support\NepaliDate\Rules\ValidNepaliDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StoreDebtRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'person' => ['required', 'string', 'max:80'],
            'direction' => ['required', Rule::enum(DebtDirection::class)],
            'amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'nepali_date' => ['required', 'string', new ValidNepaliDate()],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'person.required' => 'Whose money is it? Add a name.',
            'amount.required' => 'Please enter an amount.',
            'amount.gt' => 'The amount needs to be more than zero.',
            'direction.required' => 'Choose whether you lent it or borrowed it.',
            'nepali_date.required' => 'Please pick a date.',
        ];
    }
}
