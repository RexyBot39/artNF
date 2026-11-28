# Deploying artNF on Railway

`railway.json` in the repository root tells Railway how to build and release the app:

- **Build:** Railpack. It detects a Laravel app and installs the PHP extensions listed in `composer.json` (`pdo_pgsql`, `mbstring`). There is no front-end build step.
- **Before each release:** `php artisan migrate --force && php artisan db:seed --force`. The seeder is safe to run on every deploy. Outside local development it adds only the list of target publications and never creates demo logins.
- **Health check:** `/up`.

## 1. Create the project

1. In Railway, create a new project and choose **Deploy from GitHub repo**, then pick `RexyBot39/artNF` and the `main` branch.
2. In the same project, add a **PostgreSQL** database (**+ New → Database → PostgreSQL**).

## 2. Set the app's variables

On the app service, open **Variables** and add:

| Variable | Value |
|---|---|
| `APP_NAME` | `artNF` |
| `APP_ENV` | `production` |
| `APP_DEBUG` | `false` |
| `APP_KEY` | Output of `php artisan key:generate --show`, run on your own machine. Keep it secret and keep it stable: changing it signs everyone out. |
| `APP_URL` | The public URL Railway gives the service, for example `https://artnf-production.up.railway.app` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | `${{Postgres.DATABASE_URL}}` (a reference to the database service; adjust `Postgres` if you renamed it) |
| `SESSION_SECURE_COOKIE` | `true` |
| `LOG_CHANNEL` | `stderr` (so logs show up in Railway's log view) |

Then open **Settings → Networking** on the app service and generate a public domain.

## 3. Create the first account

There are no logins on a fresh deploy. Open a shell on the running service (Railway CLI: `railway ssh`, or the service's shell in the dashboard) and run:

```bash
php artisan observatory:create-user you@example.org --name="Your Name" --role=editor
```

It asks for a password (at least 12 characters). Run it again with `--role=reader` for read-only colleagues, or for an existing email to reset a password.

## 4. Optional: the fictional demo dataset

To explore the app with the invented artists, collectors and sales, set `OBSERVATORY_DEMO_DATA=true` after creating an editor and redeploy. No demo logins are created; the dataset uses your editor account. Remove the variable afterwards. Don't load it into a workspace that holds real research, because the records are fictional.

## 5. Optional: scheduled jobs

The scheduler currently runs two reports: overdue sources every 15 minutes and movement candidates weekly. Neither changes data unless asked. To run them, add a second service from the same repository with the same variables and the start command `php artisan schedule:work`. No queue worker is needed yet.

## Not verified

This configuration was written without access to Railway's documentation and has not been deployed. If the first build or release fails, the build log will name the step; send it over and it can be adjusted.
