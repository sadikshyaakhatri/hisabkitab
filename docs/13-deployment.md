# 13. Deployment and Infrastructure

> **Status:** the project has **no deployment configuration yet**: no Dockerfile, no CI/CD pipeline, no infrastructure-as-code, and no documented hosting target. This page describes what the code needs in order to run in production, and a recommended process. Everything marked *Recommended* is **not implemented**.

## Runtime requirements

| Component | Requirement |
| --- | --- |
| PHP | 8.3+ with `pdo_<driver>`, `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `fileinfo` |
| Web server | Nginx or Apache with the document root at `public/` (`public/.htaccess` is included for Apache) |
| Database | MySQL/MariaDB (`utf8mb4`), SQL Server, or SQLite (single-server only) |
| Writable paths | `storage/`, `bootstrap/cache/` |
| Background processes | None required today. No jobs are dispatched and the scheduler is unused. If `QUEUE_CONNECTION=database` stays, Laravel's own queued notifications would need a `queue:work` process |

## Production configuration

| Variable | Production value | Why |
| --- | --- | --- |
| `APP_ENV` | `production` | Disables dev behaviour; `migrate` asks for confirmation unless `--force` |
| `APP_DEBUG` | `false` | **Never** expose stack traces |
| `APP_KEY` | Unique, generated once, kept secret | Cookie and session encryption |
| `APP_URL` | `https://your-domain` | Correct absolute URLs, signed links |
| `LOG_LEVEL` | `warning` or `error` | Less noise |
| `SESSION_SECURE_COOKIE` | `true` | Cookie only over HTTPS |
| `SESSION_ENCRYPT` | `true` (recommended) | Session payloads encrypted at rest |
| `MAIL_MAILER` | `smtp` / provider | Otherwise reset links are written to the log |
| `DB_*` | Managed DB credentials | |

## Build process

```bash
composer install --no-dev --optimize-autoloader
npm ci && npm run build            # outputs public/build (git-ignored)
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
```

`public/build`, `vendor/` and `node_modules/` are git-ignored, so they must be produced during the build, not committed.

## Database deployment

```bash
php artisan migrate --force
```

- Do **not** run `db:seed` in production. `DemoSeeder` creates a known-password account.
- Every migration has a `down()`, so `php artisan migrate:rollback --step=1` can undo the last release's schema change. Take a **database backup before migrating** anyway: a `down()` that drops a column cannot restore its data.

## Health checks

`GET /up` (configured in `bootstrap/app.php`) returns **200** when the framework boots and **500** if it throws an exception. It does **not** check the database. For a deeper readiness probe, add a route that runs `DB::select('select 1')`.

## Recommended deployment process *(not implemented)*

```mermaid
flowchart LR
    A[Push to main] --> B["CI: composer install<br/>pint --test<br/>php artisan test"]
    B --> C["Build: composer --no-dev<br/>npm ci && npm run build"]
    C --> D["Release dir<br/>(symlinked storage, .env)"]
    D --> E["php artisan migrate --force<br/>config/route/view cache"]
    E --> F["Atomic symlink switch<br/>current → new release"]
    F --> G["Smoke test GET /up"]
    G -- fail --> H["Switch symlink back<br/>(optionally migrate:rollback)"]
```

### Suggested CI (GitHub Actions)

```yaml
# .github/workflows/ci.yml  (suggested, not in the repo)
name: CI
on: [push, pull_request]
jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - uses: shivammathur/setup-php@v2
        with: { php-version: '8.3', extensions: 'pdo_sqlite, mbstring' }
      - run: composer install --no-interaction --prefer-dist
      - run: cp .env.example .env && php artisan key:generate
      - run: ./vendor/bin/pint --test
      - run: php artisan test
```

### Suggested Docker setup

A minimal production image would use `php:8.3-fpm` with the needed extensions, a multi-stage Node step for `npm run build`, and Nginx in front. Nothing like this exists in the repository yet.

## Rollback strategy

| Layer | Rollback |
| --- | --- |
| Code | Redeploy the previous release, or switch the symlink back |
| Schema | `php artisan migrate:rollback --step=N` (every migration implements `down()`) |
| Data | Restore the pre-deploy backup. The only way to recover data lost by a destructive `down()` |
| Caches | `php artisan optimize:clear` after switching |
