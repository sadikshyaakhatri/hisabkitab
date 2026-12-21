<?php

declare(strict_types=1);

namespace App\Http\Requests\Households;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

final class JoinHouseholdRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'join_code' => ['required', 'string', 'max:8'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($this->user()->isInHousehold()) {
                $validator->errors()->add('join_code', 'Leave your current household before joining another.');
            }
        });
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'join_code.required' => 'Enter the code they shared with you.',
        ];
    }
}
