<?php

declare(strict_types=1);

namespace App\Http\Requests\Goals;

use App\Support\NepaliDate\Rules\ValidNepaliDate;
use Illuminate\Foundation\Http\FormRequest;

final class StoreGoalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'target_amount' => ['required', 'numeric', 'gt:0', 'max:99999999.99'],
            'target_nepali_date' => ['required', 'string', new ValidNepaliDate()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'name.required' => 'Give the goal a name, like Dashain.',
            'target_amount.required' => 'How much do you want to have saved?',
            'target_amount.gt' => 'The target needs to be more than zero.',
            'target_nepali_date.required' => 'Pick the date you need it by.',
        ];
    }
}
