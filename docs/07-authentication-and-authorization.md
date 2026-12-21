# 7. Authentication and Authorization

## Summary

| Concern | Implementation |
| --- | --- |
| Mechanism | **Stateful session authentication** (Laravel `web` guard, `session` driver, Eloquent user provider), scaffolded by **Laravel Breeze** |
| Session store | `SESSION_DRIVER=database` (`sessions` table), 120-minute lifetime, `HttpOnly`, `SameSite=Lax` |
| Password hashing | bcrypt through the `'hashed'` cast and `Hash::make`; `BCRYPT_ROUNDS=12` (4 in tests) |
| Password policy | `Password::defaults()` (Laravel default: minimum 8 characters) + confirmation field |
| Remember me | Supported (`remember` checkbox → `remember_token`) |
| Tokens / JWT / refresh tokens | **Not used.** There is no API, so there are no bearer tokens |
| Roles | Household `owner` / `member` only (`HouseholdRole` enum). **No application-wide RBAC** (no admin role, permission tables or gates) |
| Resource authorisation | Laravel Policies, auto-discovered |

## Auth endpoints

From `routes/auth.php` (Breeze).

| Method | URI | Middleware | Purpose |
| --- | --- | --- | --- |
| GET / POST | `/register` | guest | Show form / create account and log in |
| GET / POST | `/login` | guest | Show form / authenticate (rate-limited) |
| GET / POST | `/forgot-password` | guest | Request a reset link |
| GET | `/reset-password/{token}` | guest | Reset form |
| POST | `/reset-password` | guest | Set new password |
| GET | `/verify-email` | auth | Verification notice |
| GET | `/verify-email/{id}/{hash}` | auth, `signed`, `throttle:6,1` | Verify the email address |
| POST | `/email/verification-notification` | auth, `throttle:6,1` | Resend the verification email |
| GET / POST | `/confirm-password` | auth | Re-enter password |
| PUT | `/password` | auth | Change password (`current_password` required) |
| POST | `/logout` | auth | Log out |

### Validation

| Endpoint | Rules |
| --- | --- |
| Register | `name` required ≤255; `email` required, lowercase, email, ≤255, unique; `password` required, confirmed, `Password::defaults()` |
| Login | `email` required, email; `password` required; `remember` optional boolean |
| Password update | `current_password` required + must match; `password` required, `Password::defaults()`, confirmed (error bag `updatePassword`) |

## Registration flow

```mermaid
sequenceDiagram
    actor U as Visitor
    participant C as RegisteredUserController
    participant DB as users
    participant E as Event bus
    U->>C: POST /register (name, email, password, password_confirmation)
    C->>C: validate
    C->>DB: INSERT (password = bcrypt hash)
    C->>E: Registered event (verification mail only if User implements MustVerifyEmail)
    C->>C: Auth::login(user)
    C-->>U: 302 → /dashboard
```

## Login flow

```mermaid
sequenceDiagram
    actor U as User
    participant LR as LoginRequest
    participant RL as RateLimiter
    participant A as Auth (web guard)
    participant S as Session
    U->>LR: POST /login (email, password, remember?)
    LR->>RL: tooManyAttempts(email|ip, 5)?
    alt locked out
        LR-->>U: 302 back, error "Too many login attempts. Please try again in N seconds."
    end
    LR->>A: attempt(email, password, remember)
    alt bad credentials
        LR->>RL: hit(email|ip)
        LR-->>U: 302 back, error "These credentials do not match our records."
    else success
        LR->>RL: clear(email|ip)
        LR->>S: regenerate() (prevents session fixation)
        LR-->>U: 302 → intended URL or /dashboard
    end
```

- The throttle key is `lower(email)|ip`, transliterated. After **5** failed attempts the key is locked out for the limiter's decay window (60 s by default). This happens in `LoginRequest::ensureIsNotRateLimited()`.
- The failure message is the same whether the email exists or not, so the form does not reveal which accounts exist.

## Logout

`POST /logout` logs out of the `web` guard, **invalidates** the session and **regenerates the CSRF token**, then redirects to `/`. Account deletion (`DELETE /settings`) does the same after deleting the user.

## Password reset

Standard Laravel broker: tokens live in `password_reset_tokens`, expire after **60 minutes**, and can be requested at most once per **60 seconds** per user (`config/auth.php`). With the default `MAIL_MAILER=log`, the reset email is written to `storage/logs/laravel.log` instead of being sent.

## Email verification: current status

The app routes use `['auth', 'verified']`, but **`User` does not implement `MustVerifyEmail`** (the import is commented out in `app/Models/User.php`). Laravel's `EnsureEmailIsVerified` middleware only acts on users that implement that contract. As a result:

- Verification is **not enforced**. Unverified users can use the whole app.
- No verification email is sent on registration.

Enabling it is a one-line change (`class User extends Authenticatable implements MustVerifyEmail`) plus a real mail driver. This is listed under [Future Improvements](16-future-improvements.md).

## Protected routes

| Group | Middleware | Routes |
| --- | --- | --- |
| Public | none | `/`, `/up` |
| Guest-only | `guest` | register, login, forgot/reset password |
| App | `auth`, `verified` | Everything under dashboard, income, expenses, transactions, quick-add, budget, reports, lend-borrow, goals, recurring, household |
| Account | `auth` | `/settings`, verify-email, confirm-password, `/password`, logout |

`/confirm-password` exists, but **no route currently applies the `password.confirm` middleware**, so nothing asks the user to re-confirm their password. Account deletion asks for the current password directly instead.

## Authorization

### Model

Authorisation is **ownership-based**, with household sharing for the ledger and budgets:

```mermaid
flowchart TD
    Q{"Request touches<br/>a specific record?"}
    Q -- "No (lists, totals)" --> V["Repository applies scopeVisibleTo(user)"]
    V --> VH{"user.household_id set?"}
    VH -- yes --> H["WHERE household_id = user.household_id"]
    VH -- no --> P["WHERE user_id = user.id AND household_id IS NULL"]
    Q -- "Yes (edit, delete, repay…)" --> POL["Controller: $this->authorize(ability, model)"]
    POL --> PT{"Which policy?"}
    PT -- Transaction --> T1{"user.id == row.user_id?"}
    T1 -- yes --> OK[Allow]
    T1 -- no --> T2{"row.household_id != null AND<br/>== user.household_id?"}
    T2 -- yes --> OK
    T2 -- no --> DENY["403 Forbidden"]
    PT -- "Debt / SavingsGoal /<br/>RecurringRule / QuickAddShortcut" --> O{"user.id == row.user_id?"}
    O -- yes --> OK
    O -- no --> DENY
```

### Policies

| Policy | Abilities | Rule |
| --- | --- | --- |
| `TransactionPolicy` | view, update, delete | Recorder **or** a member of the household the row was recorded into |
| `DebtPolicy` | update (repay/settle), delete | Owner only |
| `SavingsGoalPolicy` | update (contribute), delete | Owner only |
| `RecurringRulePolicy` | view, update (confirm/skip/toggle), delete | Owner only |
| `QuickAddShortcutPolicy` | update (edit/move), delete | Owner only |

`UpdateTransactionRequest::authorize()` calls the policy **before validation**. A foreign transaction therefore gets `403` instead of leaking which categories it accepts.

### Household roles

| Action | Owner | Member |
| --- | --- | --- |
| See/edit shared transactions & budgets | ✅ | ✅ |
| See the join code and member list | ✅ | ✅ |
| Remove another member | ✅ | ❌ |
| Remove self through "remove member" | ❌ (must use *leave*) | ❌ |
| Leave the household | ✅ | ✅ |

Member removal is checked in `HouseholdService::removeMember()`, not in a policy. The controller turns a `false` result into `403`.

### Mass-assignment protection

`user_id` is **not fillable** on `Transaction`, `Debt`, `SavingsGoal`, `RecurringRule` or `QuickAddShortcut`. Rows are created through `$user->relation()->create(...)`, so a crafted `user_id` field cannot attach a record to another account. `User` only allows `name`, `email` and `password`. `household_id` and `household_role` are set explicitly by the repository.

### Known authorisation edge cases

| Case | Behaviour |
| --- | --- |
| A user leaves a household | Rows they recorded into it stay in the household ledger and disappear from their personal list (`visibleTo` requires `household_id IS NULL`). They can still edit them **by direct URL**, because the policy lets the recorder keep access. |
| The owner leaves | Allowed. The household keeps its `owner_id`, but the former owner can no longer remove members, because removal requires being in the household. The household then has no active owner. |
| Bound IDs belong to someone else | Returns `403`, not `404`. This confirms that the ID exists. |
