# Deploy Reloop on Railway

This guide puts Reloop online at a free `https://….up.railway.app` address. Every step happens in the browser. Allow about 30–45 minutes the first time.

The finished project has **three services**:

| Service | What it runs | Public address |
|---|---|---|
| **web** | The app (FrankenPHP serving Laravel and the built React pages) | yes |
| **worker** | Queue worker and scheduler (payment checks, offer expiry, unpaid-order cancelling, auto-completion, clearing old stories) | no |
| **MySQL** | The database | no (private network) |

> **Cost.** New Railway accounts get a one-time trial credit: $5 for 30 days, no card needed. These three services use most of that within roughly two weeks, which covers the submission. Before the credit runs out, either upgrade to Hobby ($5/month, includes $5 of usage) or move to a free Linux server (see "Moving later" at the end). When the credit ends, services stop, but the database volume is kept for 30 days.

---

## Before you start

1. **An APP_KEY.** On your computer, in the project folder, run:
   ```
   php artisan key:generate --show
   ```
   Copy the line it prints (it starts with `base64:`). Don't commit it anywhere.
2. **The admin login** you want for the live site: an email address and a long password.
3. **Access to the repository.** Railway has to be allowed to read `Brosflask/RELOOP_APP`. The repository belongs to the **Brosflask** account, so the easiest way is for that account's owner to do step 1 below, or to approve Railway's GitHub access when GitHub asks.

---

## 1. Create the project

1. Go to **railway.com** and sign in **with GitHub**. A GitHub sign-in also unlocks full network access on the trial.
2. Click **New Project → Deploy from GitHub repo** and pick **RELOOP_APP**. If it isn't listed, click **Configure GitHub App** and give Railway access to the repository.
3. Railway starts a first build straight away. **It will fail or show errors until the variables are set. That's expected.**
4. Click the new service, then **Settings**:
   - **Service name:** `web`
   - **Source → Branch:** `main`

## 2. Add the database

1. In the project, click **+ New → Database → Add MySQL**.
2. Wait until it shows as running. Its name should be **MySQL**. If it has another name, use that name in `DB_URL` below.

## 3. Set the web service's variables

1. Open **web → Variables → Raw Editor**.
2. Paste the block below, then replace the three `CHANGE-ME` values:

```
APP_NAME=Reloop
APP_ENV=production
APP_DEBUG=false
APP_KEY=CHANGE-ME-base64-key-from-key-generate
APP_URL=https://CHANGE-ME.up.railway.app
TRUSTED_PROXIES=*
DB_CONNECTION=mysql
DB_URL=${{MySQL.MYSQL_URL}}
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
LOG_CHANNEL=stderr
LOG_LEVEL=warning
MAIL_MAILER=log
REQUIRE_EMAIL_VERIFICATION=false
PAYMENTS_DRIVER=manual
ADMIN_NAME=Reloop Admin
ADMIN_EMAIL=CHANGE-ME@example.com
ADMIN_PASSWORD=CHANGE-ME-long-password
RAILPACK_PHP_EXTENSIONS=gd,exif,intl,pdo_mysql
```

What the less obvious variables do:

- `TRUSTED_PROXIES=*`: Railway ends HTTPS before the request reaches the app. This tells Laravel to trust that proxy, so links and form posts stay on `https://`.
- `DB_URL=${{MySQL.MYSQL_URL}}`: Railway fills in the database address, user and password for you.
- `PAYMENTS_DRIVER=manual`: buyers pay sellers directly and the seller confirms, until the MTN MoMo merchant account is approved.
- `RAILPACK_PHP_EXTENSIONS`: installs GD (resizing photos), EXIF (turning phone photos upright) and the MySQL driver.

3. Click **Update Variables**.

## 4. Give it a public address

1. **web → Settings → Networking → Generate Domain.** If Railway asks for a port, accept the one it suggests (usually 8080).
2. Copy the address, for example `reloop-production.up.railway.app`.
3. Go back to **Variables**, set `APP_URL=https://reloop-production.up.railway.app` (your address, with `https://`), and save.

## 5. Keep uploaded photos (volume)

Railway's disk is wiped on every deploy. Photos and ID documents must live on a volume:

1. Right-click the **web** service (or use the command palette) and choose **Attach Volume**.
2. **Mount path:** `/app/storage/app`
3. Save. The service redeploys.

## 6. Add the background worker

1. Click **+ New → GitHub Repo** and pick **RELOOP_APP** again.
2. **Settings:**
   - **Service name:** `worker`
   - **Source → Branch:** `main`
   - **Deploy → Custom Start Command:** `sh railway/run-worker.sh`
   - Don't generate a domain for it.
3. **Variables → Raw Editor:** paste **the same block** as the web service, with the same values.
4. Deploy. The worker waits for the web service to create the tables. It then adds the user roles and your admin account, and starts the scheduler and queue.

## 7. Check it works

1. Open the web service's **Deployments → View logs**. During startup it runs the migrations. Look for `Migrating:` / `DONE` lines and no red errors.
2. Open the worker's logs. You should see `Seeding database`, and then the scheduler and queue worker start.
3. Visit `https://<your address>`:
   - Log in with `ADMIN_EMAIL` / `ADMIN_PASSWORD`.
   - Register a test account, upload a profile picture, then redeploy and check the picture is still there (this proves the volume works).
   - On a phone, open the site in Chrome and use **Add to Home screen**.

## Demo accounts on the live site (optional, for presentations)

By default the demo accounts (`…@demo.reloop.test`) are **never** created on a live site. To show the full demo journey online, add these three variables to the **web** service and redeploy:

```
SEED_DEMO_DATA=true
ALLOW_DEMO_DATA_IN_PRODUCTION=true
DEMO_PASSWORD=choose-a-strong-password
```

`DEMO_PASSWORD` must be at least 12 characters and not `password`, otherwise the app refuses. Every demo account uses it. The demo data is created once, on the next start, and is skipped after that. Share the password only with the people marking the project.

## 8. Updating the live site

Every merge into `main` redeploys both services automatically. Database changes (new migrations) run on their own when the web service starts.

---

## Troubleshooting

| Symptom | Fix |
|---|---|
| Page loads without styles, or forms fail with 419 | `APP_URL` must be the exact `https://` address, and `TRUSTED_PROXIES=*` must be set. Redeploy after changing them. |
| `SQLSTATE … Connection refused` | Check that `DB_URL` says `${{MySQL.MYSQL_URL}}` and that the MySQL service's name matches. |
| "No application encryption key" | `APP_KEY` is missing. Paste the `base64:` key from `php artisan key:generate --show`. |
| Worker log: "Set ADMIN_EMAIL and ADMIN_PASSWORD" | Add both variables to the **worker** too. |
| Uploaded pictures disappear after a deploy | The volume isn't attached to **web** at `/app/storage/app`. |
| Photos upload but don't display | Redeploy the web service once after attaching the volume; the start script recreates the `public/storage` link. |
| Service stopped | The trial credit ran out. Upgrade to Hobby or move hosts. |

Railway's own Laravel guide: https://railway.com/guides/laravel

## Moving later

Everything the app needs is in the repository, so it can move to any Linux server (for example Oracle Cloud Always Free) without code changes:

1. Export the database from the Railway MySQL service.
2. Copy the files from the volume (`storage/app`).
3. Set it up on the new server with the same variables, but leave `TRUSTED_PROXIES` empty when Nginx serves HTTPS directly.
