# 2. Technology Stack

Versions are the ones resolved in `composer.lock` and `package-lock.json`.

## Backend

| Concern | Technology | Version | Notes |
| --- | --- | --- | --- |
| Language | PHP | `^8.3` (developed on 8.5.1) | `declare(strict_types=1)` throughout, enforced by `pint.json` |
| Framework | Laravel | 13.33.0 | Uses the streamlined `bootstrap/app.php` configuration style |
| ORM | Eloquent | (bundled) | Accessed through repository interfaces, not directly from controllers |
| Database | MySQL / MariaDB, SQLite, **SQL Server** | n/a | All three are exercised: MySQL is the `.env.example` default, SQLite runs the test suite, and SQL Server is the current local `.env` driver. See [Database Design](05-database.md#multi-driver-support) |
| Authentication | Laravel Breeze (Blade stack) | 2.4.2 | Session-based auth scaffolding; controllers live in `app/Http/Controllers/Auth` |
| Validation | Laravel Form Requests + custom rule | (bundled) | `App\Support\NepaliDate\Rules\ValidNepaliDate` validates BS dates |
| Calendar conversion | In-house `NepaliDate` subsystem | n/a | Month-length data from the MIT-licensed [`nepali-date-converter`](https://github.com/subeshb1/Nepali-Date) |
| Icons | Lucide SVG paths, inlined server-side | n/a | `app/Support/Icons/IconPaths.php` (licence in `LUCIDE-LICENSE.txt`) |

## Frontend

| Concern | Technology | Version | Notes |
| --- | --- | --- | --- |
| Templates | Blade + anonymous components | (bundled) | 24 reusable components in `resources/views/components` |
| Interactivity | Alpine.js | 3.17.4 | Registers `nepaliDatePicker` data and a `$nepaliDigits` magic (`resources/js/app.js`) |
| CSS | Tailwind CSS (via PostCSS) | 3.4.19 | Custom palette in `tailwind.config.js`; `@tailwindcss/forms` plugin |
| Bundler | Vite + `laravel-vite-plugin` | 8.3.0 / 3.2.0 | Entries: `resources/css/app.css`, `resources/js/app.js` |
| Web fonts | Bunny Fonts (Mukta, Bricolage Grotesque) | n/a | Loaded from `fonts.bunny.net`, a GDPR-friendly Google Fonts mirror |

> `@tailwindcss/vite` (Tailwind 4's Vite plugin) is installed in `package.json` but **not used**. `vite.config.js` does not load it, and Tailwind 3 runs through PostCSS. See [Future Improvements → Technical debt](16-future-improvements.md#technical-debt).

## Testing and quality

| Tool | Version | Use |
| --- | --- | --- |
| PHPUnit | 12.5.35 | Unit and feature tests (`phpunit.xml`) |
| Faker | 1.24.1 | Model factories |
| Mockery | 1.6.15 | Available. No current test uses it |
| Laravel Pint | 1.32.1 | PSR-12 plus strict types, alphabetical imports, no unused imports, trailing commas (`pint.json`) |
| Collision | 8.9.5 | Readable CLI test failures |

## Development tooling

| Tool | Purpose |
| --- | --- |
| Laravel Tinker | REPL |
| Laravel Pail | Tail application logs in the terminal |
| Laravel Boost | Gives AI coding assistants Laravel-specific project context (dev only) |
| Laravel Pao | Agent-friendly (JSON) output for PHPUnit and Pint (dev only) |
| Composer scripts | `composer setup`, `composer dev`, `composer test` (see [Setup](11-setup.md)) |

**Not present:** Docker, CI pipeline, static analysis (PHPStan/Larastan), error tracking service. See [Deployment](13-deployment.md).

## Why these choices

| Decision | Reasoning |
| --- | --- |
| **Server-rendered Blade over an SPA** | The app is form-driven CRUD with a dashboard. Server rendering keeps the whole stack in one language, gets CSRF and session auth for free, needs no API versioning, and gives fast first paint on low-end phones. Alpine covers the few interactive pieces (date picker, modals). |
| **Laravel Breeze** | Ships a reviewed, tested auth flow (rate-limited login, password reset, email verification, password confirmation). Writing that by hand adds risk without showing anything new. |
| **In-house BS conversion instead of a Composer package** | The conversion is the core correctness concern of the app. Owning roughly 150 lines of code, with a round-trip test over the full supported range, is easier to audit than a dependency. The month-length *data* is borrowed and credited, because BS month lengths are fixed by decree and cannot be derived. |
| **PHP's `DateTimeImmutable` for the Gregorian side** | Leap years and Gregorian month lengths are never re-implemented. The converter only counts days from a single epoch. |
| **Repository interfaces** | Services depend on contracts (`TransactionRepository` etc.) bound in `DomainServiceProvider`. This keeps query logic in one place per aggregate and lets the household-visibility rule be applied consistently. |
| **Tailwind + Alpine** | Small runtime, no build-time framework lock-in, and fits Blade components naturally. |
