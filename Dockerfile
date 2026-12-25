# syntax=docker/dockerfile:1
#
# Production image for Vercel (runtime: "container", see vercel.json) or any
# container host. Based on Vercel's "Laravel with Docker" guide (FrankenPHP),
# extended with pdo_mysql, a Vite asset build and database-backed sessions.

# ── PHP runtime with the extensions the app needs ──────────────────────────
FROM dunglas/frankenphp:1-php8.4-bookworm AS base
RUN cp "$PHP_INI_DIR/php.ini-production" "$PHP_INI_DIR/php.ini" \
    && install-php-extensions intl zip pdo_mysql opcache
WORKDIR /app

# ── Composer dependencies (no dev packages) ───────────────────────────────
FROM base AS vendor
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
COPY composer.json composer.lock ./
RUN composer install --no-dev --no-scripts --no-autoloader --prefer-dist --no-interaction

# ── Front-end assets (Vite + Tailwind) ────────────────────────────────────
FROM node:22-bookworm-slim AS assets
WORKDIR /app
COPY package.json package-lock.json .npmrc ./
RUN npm ci --no-audit --no-fund
COPY vite.config.js postcss.config.js tailwind.config.js ./
COPY resources ./resources
# tailwind.config.js also scans Laravel's pagination views for class names.
COPY --from=vendor /app/vendor/laravel/framework/src/Illuminate/Pagination/resources/views \
     ./vendor/laravel/framework/src/Illuminate/Pagination/resources/views
RUN npm run build

# ── Application ───────────────────────────────────────────────────────────
FROM vendor AS app
COPY . .
COPY --from=assets /app/public/build ./public/build
RUN mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views \
        storage/logs bootstrap/cache \
    && composer dump-autoload --no-dev --classmap-authoritative --no-interaction \
    && php artisan package:discover --ansi

# ── Runtime ───────────────────────────────────────────────────────────────
FROM base AS runtime
COPY --from=app --chown=www-data:www-data /app /app
COPY Caddyfile /etc/frankenphp/Caddyfile
RUN setcap CAP_NET_BIND_SERVICE=+eip /usr/local/bin/frankenphp \
    && chown -R www-data:www-data /config/caddy /data/caddy

# Defaults only. Secrets (APP_KEY, DB_*) come from the host's environment.
# Sessions and cache live in the database so every instance shares them.
# The CA bundle lets pdo_mysql verify TLS to hosted MySQL (e.g. TiDB Cloud).
ENV PORT=80 \
    APP_ENV=production \
    APP_DEBUG=false \
    LOG_CHANNEL=stderr \
    DB_CONNECTION=mysql \
    MYSQL_ATTR_SSL_CA=/etc/ssl/certs/ca-certificates.crt \
    SESSION_DRIVER=database \
    SESSION_SECURE_COOKIE=true \
    CACHE_STORE=database \
    QUEUE_CONNECTION=sync \
    MAIL_MAILER=log

USER www-data
CMD ["frankenphp", "run", "--config", "/etc/frankenphp/Caddyfile"]
