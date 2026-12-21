# 14. Logging and Monitoring

> **Status:** the application uses Laravel's **default logging configuration** and contains **no application-level logging calls**: there are no `Log::` calls in `app/`. There is no error-tracking, APM or metrics integration.

## Logging configuration

From `config/logging.php` and `.env.example`:

| Setting | Value | Effect |
| --- | --- | --- |
| `LOG_CHANNEL` | `stack` | Fan-out channel |
| `LOG_STACK` | `single` | One file: `storage/logs/laravel.log` |
| `LOG_LEVEL` | `debug` | Everything at debug level and above |
| `LOG_DEPRECATIONS_CHANNEL` | `null` | PHP/Laravel deprecations discarded |

Other channels available without code changes: `daily` (rotating files), `stderr` (for containers), `syslog`, `errorlog`, `slack`, `papertrail`.

### Log levels in use

| Level | Source |
| --- | --- |
| `error` | Unhandled exceptions, logged automatically by Laravel's exception handler |
| `info` / `debug` | Only framework internals. With `MAIL_MAILER=log`, **outgoing emails (including password-reset links) are written at debug level** |

### What is *not* logged

| Item | Status |
| --- | --- |
| Request/access logs | Not implemented in the app. Rely on web server logs (Nginx/Apache) |
| Authentication events (login, failed login, lockout) | Not logged. Laravel fires `Login`, `Failed` and `Lockout` events, but there are no listeners |
| Domain events (household join/leave, member removal, account deletion) | Not logged |
| Slow queries | Not logged |

## Viewing logs locally

```bash
php artisan pail            # live tail with filtering (laravel/pail)
tail -f storage/logs/laravel.log
```

## Health monitoring

| Signal | Mechanism |
| --- | --- |
| App up | `GET /up` → 200. Suitable for an uptime monitor or load-balancer health check |
| Database reachable | **Not checked** by `/up` |
| Queue health | Not applicable: no jobs are dispatched |

## Error tracking and performance monitoring

Not implemented. There is no Sentry, Bugsnag, Flare, Laravel Nightwatch/Pulse/Telescope, or OpenTelemetry. (`phpunit.xml` sets `PULSE_ENABLED`, `TELESCOPE_ENABLED` and `NIGHTWATCH_ENABLED` to `false`, but none of those packages is installed.)

## Recommendations

1. Use `LOG_STACK=daily` (with a retention period) or `stderr` in containers.
2. Add listeners for `Illuminate\Auth\Events\Failed` and `Lockout` to record suspicious login activity, including the IP and **no passwords**.
3. Log household membership changes and account deletions at `info` level, with user IDs, for an audit trail.
4. Add an error tracker (e.g. Sentry) with PII scrubbing. Amounts and the names of people in debts are personal data.
5. Add Laravel Pulse or Nightwatch to monitor slow requests and queries. `DashboardService::summaryFor()` runs 19 queries and `ReportService::fiscalYear()` runs 15 (measured against the demo seed).
6. Extend the health check to cover the database.
