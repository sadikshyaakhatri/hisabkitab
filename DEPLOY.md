# Deploying HisabKitab for free (Vercel + TiDB Cloud)

The repository is ready to deploy. Everything below is about **accounts and settings**; no code changes are needed.

| Piece | Service | Cost |
| --- | --- | --- |
| App (PHP container) | [Vercel](https://vercel.com), Hobby plan | Free |
| Database (MySQL-compatible) | [TiDB Cloud](https://tidbcloud.com), Starter | Free |

What is already in the repo:

| File | Purpose |
| --- | --- |
| `Dockerfile` | FrankenPHP (PHP 8.4) image: Composer install, Vite/Tailwind build, `pdo_mysql`, runs as `www-data` |
| `Caddyfile` | Web server config; listens on Vercel's `$PORT` |
| `vercel.json` | Tells Vercel to run the app as a container service |
| `.dockerignore` | Keeps `.env`, local databases, `vendor/` and `node_modules/` out of the image |
| `bootstrap/app.php` | Trusts the proxy so URLs and secure cookies use `https` |

The image already defaults to production settings: `APP_ENV=production`, `APP_DEBUG=false`, logs to Vercel's log viewer, sessions and cache in the database, and TLS to MySQL.

---

## Step 1: Create the free database (TiDB Cloud)

1. Sign up at <https://tidbcloud.com> and create a **Starter** cluster (the free tier). Pick the region closest to you.
2. Open the cluster, click **Connect**, and generate a password. Note down:
   - **Host**, e.g. `gateway01.<region>.prod.aws.tidbcloud.com`
   - **Port**: `4000`
   - **User**, e.g. `xxxxxxxx.root`
   - **Password**
3. Open the **SQL Editor** in TiDB Cloud and run:
   ```sql
   CREATE DATABASE hisabkitab;
   ```

## Step 2: Create the tables (from your computer)

Vercel has no command line, so run the migrations from your machine against TiDB. In **Git Bash**, from the project folder, replace the values in `<…>` and run:

```bash
export DB_CONNECTION=mysql DB_HOST=<host> DB_PORT=4000 DB_DATABASE=hisabkitab \
       DB_USERNAME='<user>' DB_PASSWORD='<password>' \
       MYSQL_ATTR_SSL_CA="C:/Program Files/Git/mingw64/etc/ssl/certs/ca-bundle.crt"

php artisan migrate --force
```

These variables override your `.env` for this terminal only. Your local SQL Server setup is untouched.

**Optional: demo data for visitors.** Run this in the same terminal:

```bash
php artisan db:seed --force
```

It creates the login `demo@hisabkitab.test` / `password` with a month of sample data, so recruiters can try the app. Everyone who knows the password shares that account; don't put real data in it.

Close the terminal afterwards so the database password doesn't stay in it.

## Step 3: Generate a production key

```bash
php artisan key:generate --show
```

Copy the output (`base64:…`). It is **secret**: don't commit it or reuse your local key.

## Step 4: Deploy on Vercel

1. Sign up at <https://vercel.com> **with your GitHub account**.
2. **Add New → Project →** import `sadikshyaakhatri/hisabkitab`. Vercel reads `vercel.json` and builds the `Dockerfile`; there is no framework preset to choose.
3. Before clicking Deploy, open **Environment Variables** and add:

   | Name | Value |
   | --- | --- |
   | `APP_KEY` | the key from step 3 |
   | `APP_URL` | `https://<your-project>.vercel.app` (fix it after the first deploy if the name differs) |
   | `DB_HOST` | TiDB host |
   | `DB_PORT` | `4000` |
   | `DB_DATABASE` | `hisabkitab` |
   | `DB_USERNAME` | TiDB user |
   | `DB_PASSWORD` | TiDB password |

4. Click **Deploy**. The first build takes a few minutes (Composer + npm + image).
5. If the final URL differs from what you put in `APP_URL`, update it under **Settings → Environment Variables**, then **Redeploy**.

## Step 5: Check it

| URL | Expected |
| --- | --- |
| `https://<your-project>.vercel.app/up` | Laravel's "Application up" page |
| `https://<your-project>.vercel.app/` | Welcome page |
| `/login` | Log in with the demo account (if you seeded it), or register |

Every push to `main` now redeploys automatically. When you add a migration, run step 2 again **before** pushing.

---

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| Build fails: container/services runtime not available on your plan | Vercel's guide does not say whether the Hobby plan supports container services. If it doesn't, the same `Dockerfile` runs unchanged on any free container host (e.g. Render or Koyeb). Create a web service from the repo, set the same environment variables, and expose port 80. |
| `502 Bad Gateway` | The server must listen on `$PORT`. Don't change the first line of `Caddyfile` (`:{$PORT:80}`) |
| `500` + "No application encryption key" in the logs | `APP_KEY` is missing or doesn't start with `base64:` |
| "Connections using insecure transport are prohibited" | TLS isn't being used. The image sets `MYSQL_ATTR_SSL_CA`; don't override it with an empty value |
| `SQLSTATE… Access denied` | Wrong `DB_USERNAME` / `DB_PASSWORD`. TiDB users include a prefix (`xxxxxxxx.root`) |
| `Base table or view not found: sessions` | Step 2 wasn't run against the TiDB database |
| Links or redirects use `http://` | Make sure `APP_URL` starts with `https://` |
| Password-reset emails never arrive | Mail is set to `log`, so emails appear in Vercel's **Logs** tab. Configure an SMTP provider (`MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_USERNAME`, `MAIL_PASSWORD`, …) before relying on it |

Logs: Vercel dashboard → your project → **Logs**.

## Known limits of this setup

- **Email** is not sent (log mailer) until you add an SMTP provider. Email verification is not enforced.
- **No background workers**: this app doesn't need them.
- **The database is the only persistent storage.** Files written to disk inside the container are lost between deploys. The app doesn't store uploads, so this doesn't affect it.
- **Free-tier limits** apply on both services. Check their current pricing pages.
