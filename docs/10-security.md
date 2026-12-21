# 10. Security

This page separates protections that are **implemented** from **gaps** found during review. Gaps are tracked in [Future Improvements](16-future-improvements.md#security).

## Implemented

| Area | Measure | Where |
| --- | --- | --- |
| Password storage | bcrypt, cost 12; the `'hashed'` cast prevents storing plaintext by accident | `User::casts()`, `.env` `BCRYPT_ROUNDS` |
| Password policy | `Password::defaults()` (min 8) + confirmation; current password required to change it or delete the account | Breeze controllers |
| Brute-force protection | 5 attempts per `email|ip`, then lockout | `LoginRequest` |
| Session fixation | Session regenerated on login; invalidated + CSRF token regenerated on logout and account deletion | `AuthenticatedSessionController`, `ProfileController` |
| Session cookie | `HttpOnly`, `SameSite=Lax`; encrypted by the `web` group | `config/session.php` |
| CSRF | Laravel's `VerifyCsrfToken` on every state-changing route; `@csrf` in every form | `web` middleware group |
| SQL injection | All queries go through Eloquent/Query Builder with bound parameters. The four `selectRaw`/`havingRaw` fragments contain **no user input** (`COUNT(*) >= ?` is bound) | Repositories |
| XSS | Blade `{{ }}` escapes all output. The only `{!! !!}` prints static Lucide SVG paths from `IconPaths`, never user data | `components/icon.blade.php` |
| Data isolation | Every list and aggregate goes through `scopeVisibleTo()`; every record-level action goes through a Policy | Repositories, `app/Policies` |
| Mass assignment | `user_id` is not fillable on domain models; rows are created through the owner relationship | Models |
| Authorise before validate | `UpdateTransactionRequest::authorize()` runs the policy before revealing validation details | Form Request |
| Signed URLs | Email verification links are signed and throttled (`signed`, `throttle:6,1`) | `routes/auth.php` |
| Input bounds | Max lengths on all strings, max amounts, the search term truncated to 100 chars | Form Requests, `TransactionFilters` |
| Idempotency | Recurring confirmation cannot double-post a month | `RecurringService::confirm()` |
| Secrets | `.env` is git-ignored; config reads secrets through `env()` | `.gitignore` |
| Debug output | `APP_DEBUG` controls stack traces; tests run with `APP_ENV=testing` | `.env` |

## Not implemented / gaps found

| # | Finding | Risk | Recommendation |
| --- | --- | --- | --- |
| S1 | **`.env.sqlite.bak` is committed and contains a real `APP_KEY`.** `.gitignore` covers `.env`, `.env.backup` and `.env.production`, but not this name | Anyone with repository access can decrypt cookies and sessions encrypted with that key. If that key is reused anywhere, rotate it | Delete the file from the repo, add `.env.*` (with `!.env.example`) to `.gitignore`, run `php artisan key:generate` wherever that key was used, and consider rewriting history if the repo is public |
| S2 | **CSV formula injection.** `/transactions/export` writes `description` (quoted) as-is. A value such as `=HYPERLINK(...)` is interpreted by Excel or Sheets | Low–medium; mostly self-inflicted, but household members can plant values that another member opens | Prefix cells starting with `=`, `+`, `-`, `@`, tab or CR with `'`; build rows with `fputcsv` |
| S3 | **Email verification not enforced.** `User` does not implement `MustVerifyEmail`, so the `verified` middleware does nothing | Accounts can be created for addresses the registrant does not own | Implement `MustVerifyEmail` and configure a real mailer |
| S4 | **No rate limiting on app routes.** Only login and email verification are throttled | A logged-in client can spam writes or the export | Add `throttle:` (e.g. 60/min) to the app route group; tighter limits on export and household join |
| S5 | **Household join codes can be guessed by brute force.** 6 characters from `[A-Z0-9]` gives about 2.2 billion combinations, but there is no throttle on `/household/join` | Low with throttling, real without it | Throttle join attempts per user/IP; consider expiring or rotating codes |
| S6 | **No security headers.** There is no CSP, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy` or HSTS middleware | Clickjacking; weaker XSS defence-in-depth | Add a headers middleware or set them at the web server |
| S7 | `SESSION_ENCRYPT=false`; `SESSION_SECURE_COOKIE` unset | Session payloads readable in the DB; cookie may travel over HTTP | In production: `SESSION_SECURE_COOKIE=true`, consider `SESSION_ENCRYPT=true`, HTTPS only |
| S8 | `403` instead of `404` for other users' IDs | Confirms which record IDs exist | Optional: return 404 for records outside the user's visibility |
| S9 | `LIKE` search does not escape `%` and `_` | Users can write wildcard searches over their own data; no injection | Escape wildcards if exact matching matters |
| S10 | `password.confirm` middleware unused | Sensitive actions (household management, export) don't require a recent password | Apply to export and member removal if needed |

## CORS

No `config/cors.php` is published, and the app serves no cross-origin API. All requests are same-origin form submissions, so CORS does not apply. Laravel's default `HandleCors` middleware stays in place with framework defaults.

## Secrets management

| Secret | Location |
| --- | --- |
| `APP_KEY` | `.env` (generate with `php artisan key:generate`) |
| DB credentials | `.env` (`DB_*`) |
| Mail credentials | `.env` (`MAIL_*`), unused with the `log` mailer |

`.env.example` contains **no secrets**: `APP_KEY` is blank and `DB_PASSWORD` is empty. There is no secrets manager or vault integration; a production setup should inject environment variables from the host or platform.

## Sensitive data

| Data | Handling |
| --- | --- |
| Passwords | Hashed only; `password` and `remember_token` are `#[Hidden]` on `User` |
| Financial records | Visible only through the visibility scope and policies; deleted in cascade with the account |
| Names of people in debts, remittance senders | Stored in plain text (personal data of third parties). Included in account deletion through the cascade |
| Logs | The default `stack` → `single` channel writes `storage/logs/laravel.log`. With `MAIL_MAILER=log`, **password-reset links are written to the log**. That is fine locally but not acceptable in production |
