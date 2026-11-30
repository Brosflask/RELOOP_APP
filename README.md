# Reloop

Plastic recycling ecosystem: households, waste collectors, recycling companies, artisans and buyers, with traceable material and MTN MoMo payments.

Laravel 12 · Inertia · React · Tailwind · MySQL

## Run it locally

**On Windows with XAMPP:** follow [docs/local-setup-windows.md](docs/local-setup-windows.md).

On macOS or Linux:

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# set DB_* and ADMIN_EMAIL / ADMIN_PASSWORD in .env
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

**Demo data** (local and staging only): set `SEED_DEMO_DATA=true` before `migrate:fresh --seed`, or run `php artisan db:seed --class=DemoDataSeeder`. It creates one account per role (`household@demo.reloop.test`, `collector@…`, `recycler@…`, `artisan@…`, `buyer@…`, password from `DEMO_PASSWORD`, default `password`) and one plastic journey: a pickup, a batch, a recycled lot, a raw-material listing, a completed order to the artisan, a product listing and an unpaid buyer order. A second collector is waiting for verification so the admin queue isn't empty.

The server also needs `php artisan queue:work` and `php artisan schedule:run` every minute.

## Module guides

| Module | Owner | Guide |
|---|---|---|
| Foundation: users, roles, sign-in, layout | Developer 1 | [docs/developer-1-guide.md](docs/developer-1-guide.md) |
| Collection and traceability | Developer 2 | |
| Recycling, inventory and marketplace | Developer 3 | |
| Orders, payments and admin | Developer 4 | [docs/developer-4-guide.md](docs/developer-4-guide.md) |

All work goes through pull requests into `dev`. Never push to `main` directly.
