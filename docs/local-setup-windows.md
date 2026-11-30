# Run Reloop on Windows with XAMPP

This guide gets the full app running on your own Windows computer, using the
MySQL that comes with XAMPP. It is for development and testing only. The live
site runs on a Linux server (a server setup guide will follow).

Allow about 20 minutes the first time.

---

## 1. Install the tools (once)

| Tool | Where | Check it worked (in a new PowerShell window) |
|---|---|---|
| **XAMPP** with **PHP 8.2 or newer** | apachefriends.org | `C:\xampp\php\php.exe -v` shows 8.2 or higher |
| **Composer** | getcomposer.org, run *Composer-Setup.exe*, point it at `C:\xampp\php\php.exe` | `composer -V` |
| **Node.js 22 LTS** | nodejs.org | `node -v` shows v22 |
| **Git for Windows** | git-scm.com | `git --version` |

If `php -v` says "not recognized", add `C:\xampp\php` to your PATH:
Start menu, search **"environment variables"**, then *Path*, *Edit*, *New*, `C:\xampp\php`.
Close and reopen PowerShell.

If your XAMPP has PHP 8.1 or older, install the latest XAMPP. Laravel 12 needs PHP 8.2+.

### Turn on the PHP extensions Reloop needs

Open `C:\xampp\php\php.ini` in Notepad, and make sure these lines do **not**
start with a `;` (remove the `;` if they do):

```ini
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_mysql
extension=pdo_sqlite
extension=sqlite3
extension=zip
```

Save the file. `pdo_sqlite` and `sqlite3` are only for running the tests.

---

## 2. Create the database

1. Open the **XAMPP Control Panel** and click **Start** next to **MySQL**.
   (You don't need Apache. Laravel has its own small web server.)
2. Open http://localhost/phpmyadmin. If it doesn't load, also start Apache.
3. Click **New**, name the database `reloop`, choose collation
   **utf8mb4_unicode_ci**, and click **Create**.

XAMPP's MySQL is actually MariaDB. Reloop works with it.

---

## 3. Get the code and configure it

In PowerShell, in the folder where you keep projects:

```powershell
git clone https://github.com/Brosflask/RELOOP_APP.git
cd RELOOP_APP
git checkout dev
copy .env.example .env
notepad .env
```

In `.env`, set these lines (leave the rest as they are):

```ini
APP_URL=http://127.0.0.1:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reloop
DB_USERNAME=root
DB_PASSWORD=

ADMIN_EMAIL=admin@reloop.test
ADMIN_PASSWORD=ChooseAStrongPassword1!

# Demo accounts and sample data (local only)
SEED_DEMO_DATA=true

# Without MTN sandbox keys, use the manual payment flow locally
PAYMENTS_DRIVER=manual
```

XAMPP's `root` user has no password by default, so `DB_PASSWORD=` stays empty.
If you set one in phpMyAdmin, put it here.

---

## 4. Install and set up

Still in the `RELOOP_APP` folder:

```powershell
composer install
php artisan key:generate
npm install
npm run build
php artisan migrate:fresh --seed
php artisan storage:link
```

`migrate:fresh --seed` creates every table and the admin account. With
`SEED_DEMO_DATA=true` it also adds the demo accounts and sample data.
It **wipes the database** each time, so only use it locally.

---

## 5. Run it

You need two PowerShell windows, both in the `RELOOP_APP` folder.

**Window 1: the website**
```powershell
php artisan serve
```
Open http://127.0.0.1:8000.

**Window 2: the background worker** (sends notifications and runs payment checks)
```powershell
php artisan queue:work
```

Optional third window, for the hourly jobs (cancel unpaid orders, expire offers):
```powershell
php artisan schedule:work
```

### Log in

| Who | Email | Password |
|---|---|---|
| Admin | the `ADMIN_EMAIL` you set | the `ADMIN_PASSWORD` you set |
| Household | household@demo.reloop.test | password |
| Collector | collector@demo.reloop.test | password |
| Recycler | recycler@demo.reloop.test | password |
| Artisan | artisan@demo.reloop.test | password |
| Buyer | buyer@demo.reloop.test | password |

---

## 6. Day-to-day

| You want to… | Run |
|---|---|
| Get the team's latest work | `git pull` then `composer install`, `npm install`, `npm run build`, `php artisan migrate` |
| Start again with fresh demo data | `php artisan migrate:fresh --seed` |
| See React changes instantly while coding | `npm run dev` (instead of `npm run build`) |
| Run the tests | `php artisan test` |

---

## Troubleshooting

| Message | Fix |
|---|---|
| `could not find driver` | Remove the `;` before `extension=pdo_mysql` in `php.ini` (step 1). |
| `The zip extension and unzip/7z commands are both missing` | Enable `extension=zip` in `php.ini`. |
| `SQLSTATE[HY000] [2002] No connection could be made` | MySQL isn't running. Start it in the XAMPP Control Panel. |
| `SQLSTATE[HY000] [1049] Unknown database 'reloop'` | Create the database in phpMyAdmin (step 2). |
| `Access denied for user 'root'` | `DB_PASSWORD` in `.env` doesn't match your MySQL root password. |
| MySQL won't start in XAMPP (port 3306 busy) | Another MySQL is running. Stop it in Windows *Services*, or change the port in XAMPP and in `DB_PORT`. |
| `Vite manifest not found` | Run `npm run build`. |
| Page tests fail with "Not a valid Inertia response" | Run `npm run build` first. |
| Uploaded listing images don't show | Run `php artisan storage:link`. |
| Notifications never appear | Start `php artisan queue:work` (window 2). |
