# 9. Validation and Error Handling

## Validation strategy

Validation happens in **four layers**, and each one catches a different kind of problem:

| Layer | Mechanism | Example |
| --- | --- | --- |
| 1. Request shape | **Form Requests**, one per write action (`app/Http/Requests/<Module>`) | `amount` is numeric, > 0, ≤ 99,999,999.99 |
| 2. Cross-field / contextual | `withValidator()` → `after()` hooks | A recurring rule's category must match its type; cannot create or join a household while already in one |
| 3. Domain types | Backed enums (`Rule::enum`, `Rule::in(...)`), the `ValidNepaliDate` custom rule, DTO factories | An unknown `payment_method` becomes `null` in `TransactionData` |
| 4. Domain invariants | Services, models and the database | A repayment is capped at the outstanding amount; `NepaliDate` refuses day 32 in a 31-day month; unique `(user_id, category, amount)` on shortcuts |

**Small, inline validations.** `DebtController::repay` and `GoalController::contribute` validate a single `amount` field inline with `$request->validate()`, because a dedicated Form Request would add a class for one rule.

**Query strings are lenient by design.** Filters such as `?type=`, `?year=` and `?fiscal_year=` are parsed with `tryFrom` and range checks in `TransactionFilters`, `BudgetController` and `ReportController`. Invalid values **fall back to defaults** instead of producing an error page. These are navigation inputs, not data entry.

## Rule catalogue

| Rule | Applies to | Source |
| --- | --- | --- |
| `required, numeric, gt:0, max:99999999.99` | All monetary inputs (`gte:0` for budgets; repay/contribute omit `max`) | Form Requests |
| `Rule::in(<categories for type>)` | Transaction, quick-add and budget category | `TransactionCategory::forType()` |
| `Rule::enum(...)` | `type`, `direction`, `payment_method`, recurring `category` | Enums |
| `ValidNepaliDate` | Every `*nepali_date` field | `app/Support/NepaliDate/Rules/ValidNepaliDate.php` |
| `integer, min:1, max:32` | `day_of_month` | `StoreRecurringRuleRequest` |
| `min:2000, max:2090` | Budget `year` | `NepaliDateConverter::minYear()/maxYear()` |
| `string, max:N` | `description` 255, `person` 80, goal `name` 60, household `name` 80, shortcut `label` 40, `join_code` 8, remittance sender 80 / currency 8 | Form Requests |
| `email, lowercase, unique` | Registration and profile email | Breeze |
| `current_password` | Password change, account deletion | Breeze |

### The custom date rule

```php
final class ValidNepaliDate implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) { $fail('Please pick a valid Nepali date.'); return; }
        try {
            NepaliDate::parse($value);            // format + real-calendar check
        } catch (Throwable) {
            $fail('Please pick a valid Nepali date (for example 2083-06-07).');
        }
    }
}
```

Validation reuses the value object's own constructor checks, so the validator and the domain model cannot disagree about which dates exist.

### Input normalisation

DTO factories (`*Data::fromRequest`) normalise **after** validation:
- strings are trimmed, and empty strings become `null`;
- the remittance currency is upper-cased; the household join code is trimmed and upper-cased;
- the transaction search term is trimmed and truncated to 100 characters;
- fields that do not apply are dropped (remittance details on non-remittance categories).

## User-facing messages

Every Form Request supplies custom `messages()` in plain, friendly language, for example:

| Field / rule | Message |
| --- | --- |
| `amount.gt` | "The amount needs to be more than zero." |
| `category.in` (transactions) | "Please choose a category from the list." |
| `category.in` (quick add) | "Quick add is for expenses, so pick an expense category." |
| `person.required` | "Whose money is it? Add a name." |
| `day_of_month.max` | "Nepali months have at most 32 days." |
| Recurring type/category mismatch | "Salary belongs to Income, not Expense." |
| Household join, unknown code | "No household uses that code. Double-check it and try again." |

## Response structure

### Success (writes)

```
302 Found → Location: <next page>
session: status = "<human message>"
```

The layout renders `session('status')` through the `x-alert` component. Breeze's profile pages use machine keys instead (`profile-updated`, `password-updated`), and their views translate them.

### Validation errors

| Client sends | Response |
| --- | --- |
| Normal browser form | `302` back; `$errors` (a `MessageBag`) and old input flashed to the session; fields render inline errors through `x-form.field` |
| `Accept: application/json` (or a URL under `api/*`) | `422` with `{"message": "...", "errors": {"field": ["..."]}}` |

The JSON switch is configured in [`bootstrap/app.php`](../bootstrap/app.php):

```php
->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->shouldRenderJsonWhen(
        fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
    );
})
```

No `api/*` routes exist today. The rule is there in case an API is added later.

## Exceptions and global handling

| Situation | Raised by | HTTP result |
| --- | --- | --- |
| Validation failure | `ValidationException` | 302 back / 422 JSON |
| Not logged in | `AuthenticationException` (`auth` middleware) | 302 `/login` / 401 JSON |
| Policy denied | `AuthorizationException` (`$this->authorize`) | 403 |
| Household member removal not allowed | `abort_unless($removed, 403)` | 403 |
| No household when removing a member | `abort_if($household === null, 404)` | 404 |
| Unknown bound model ID | `ModelNotFoundException` | 404 |
| Expired page / missing CSRF token | `TokenMismatchException` | 419 |
| Login throttled | `ValidationException` (in `LoginRequest`) | 302 back with a lockout message |
| Signed URL invalid (email verify) | `InvalidSignatureException` | 403 |
| Invalid BS date reaching the domain | `InvalidArgumentException` from `NepaliDate` / converter | 500. This should never happen, because validation runs first |

**Custom exception classes:** none. The domain uses `InvalidArgumentException` for impossible calendar input and returns `null` or `false` for expected "not found" or "not allowed" outcomes (`HouseholdService::join()` returns `null`; `removeMember()` returns `false`). The controller then turns those into a validation error or a `403`.

**Error pages:** Laravel's default error views. No custom `resources/views/errors/*` exist.

## HTTP status code conventions

| Code | Meaning in this app |
| --- | --- |
| 200 | Page rendered; CSV download; `/up` healthy |
| 302 | Every successful write; validation failure (HTML); unauthenticated; household GET redirects |
| 403 | Not the owner / not a household member / not the household owner |
| 404 | Unknown ID |
| 419 | CSRF token missing or expired |
| 422 | Validation failure for JSON clients |
| 429 | Email-verification routes throttled (`throttle:6,1`) |
| 500 | Unhandled error (details shown only when `APP_DEBUG=true`) |
