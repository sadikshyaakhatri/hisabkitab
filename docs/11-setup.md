# 11. Installation and Development Setup

## Prerequisites

| Requirement | Version | Notes |
| --- | --- | --- |
| PHP | **8.3 or newer** (`composer.json`: `^8.3`; developed on 8.5) | Extensions: `mbstring`, `openssl`, `pdo`, `tokenizer`, `xml`, `ctype`, `fileinfo`, plus the PDO driver for your database (`pdo_mysql`, `pdo_sqlite` or `pdo_sqlsrv`) |
| Composer | 2.x | |
| Node.js + npm | Node 20.19+ / 22.12+ (required by Vite 8) | Only needed to change or rebuild CSS/JS |
| Database | One of: MySQL 8 / MariaDB 10.6+, SQLite 3, SQL Server 2019+ | SQLite is the easiest to start with |
| Git | any | |

## 1. Clone and install

```bash
git clone <repository-url> hisabkitab
cd hisabkitab
composer install
npm install
```

Or use the bundled script, which installs dependencies, creates `.env`, generates the key, migrates and builds the assets in one go:

```bash
composer setup
```

## 2. Environment configuration

```bash
cp .env.example .env
php artisan key:generate
```

Key variables:

| Variable | Default | Purpose |
| --- | --- | --- |
| `APP_NAME` | `HisabKitab` | Also sets the session cookie name |
| `APP_ENV` / `APP_DEBUG` | `local` / `true` | Set `production` / `false` when deploying |
| `APP_URL` | `http://localhost:8000` | Used for generated URLs and asset paths |
| `APP_KEY` | *(empty)* | **Must** be generated; encrypts cookies and sessions |
| `BCRYPT_ROUNDS` | `12` | Password hashing cost |
| `DB_CONNECTION` … `DB_PASSWORD` | MySQL on `127.0.0.1:3306/hisabkitab` | See below |
| `SESSION_DRIVER` / `CACHE_STORE` / `QUEUE_CONNECTION` | `database` | All use the main database, so the session/cache/jobs tables must exist |
| `MAIL_MAILER` | `log` | Emails (password reset) go to `storage/logs/laravel.log` |
| `LOG_CHANNEL` / `LOG_LEVEL` | `stack` / `debug` | |

`APP_TIMEZONE` does not need to change. Storage is UTC, and "today" is always computed in `Asia/Kathmandu` in code.

## 3. Database

### Option A: SQLite (quickest)

```bash
touch database/database.sqlite        # PowerShell: New-Item database/database.sqlite
```

In `.env`, comment out the MySQL block and set:

```dotenv
DB_CONNECTION=sqlite
```

### Option B: MySQL / MariaDB

```sql
CREATE DATABASE hisabkitab CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hisabkitab
DB_USERNAME=root
DB_PASSWORD=<your password>
```

`utf8mb4` is required. Category labels and formatted dates contain Devanagari, and flash messages contain emoji.

### Option C: SQL Server

```dotenv
DB_CONNECTION=sqlsrv
DB_HOST=127.0.0.1
DB_PORT=1433
DB_DATABASE=hisabkitab
DB_USERNAME=<user>
DB_PASSWORD=<password>
```

Requires the `sqlsrv` and `pdo_sqlsrv` PHP extensions. The migrations detect SQL Server and use `NO ACTION` on the foreign keys that would otherwise form multiple cascade paths. Model hooks do the cleanup instead (see [Database → Multi-driver support](05-database.md#multi-driver-support)).

### Migrate and seed

```bash
php artisan migrate            # schema only
php artisan migrate --seed     # schema + demo account
php artisan migrate:fresh --seed   # rebuild from scratch (destroys data)
```

Demo login (local only): `demo@hisabkitab.test` / `password`.

## 4. Run the app

| Command | What it does |
| --- | --- |
| `composer dev` | Runs `php artisan dev`: **server + queue listener + Vite** together (see `php artisan dev:list`) |
| `php artisan serve` | PHP dev server only, at http://localhost:8000 |
| `npm run dev` | Vite dev server with hot reload (run alongside `serve`) |
| `npm run build` | Production asset build → `public/build` |

If you only run `php artisan serve` without Vite, you need `public/build` to exist, so run `npm run build` once.

## 5. Code quality

```bash
php artisan test            # or: composer test (clears config first)
./vendor/bin/pint --test    # check style
./vendor/bin/pint           # fix style
```

## Troubleshooting

| Symptom | Cause | Fix |
| --- | --- | --- |
| `No application encryption key has been specified.` | `APP_KEY` empty | `php artisan key:generate` |
| `Vite manifest not found at public/build/manifest.json` | Assets not built and Vite not running | `npm run build`, or run `npm run dev` |
| `SQLSTATE… no such table: sessions` (or `cache`) | Migrations not run; session/cache use the DB | `php artisan migrate` |
| `could not find driver` | Missing PDO extension | Enable `pdo_mysql` / `pdo_sqlite` / `pdo_sqlsrv` in `php.ini` |
| `Database file at path … does not exist` | SQLite file missing | Create `database/database.sqlite` |
| `419 Page Expired` on form submit | Session expired, or cookie domain mismatch | Reload; make sure `APP_URL` and `SESSION_DOMAIN` match the URL you use |
| Garbled Devanagari / `Incorrect string value` (MySQL) | Database not `utf8mb4` | Recreate the DB with `utf8mb4_unicode_ci` |
| "Please pick a valid Nepali date" for a real date | Year outside BS 2000–2090 | Expected: the calendar table ends there |
| Password-reset email never arrives | `MAIL_MAILER=log` | Read the link from `storage/logs/laravel.log`, or configure SMTP |
| Config changes not taking effect | Cached config | `php artisan optimize:clear` |
