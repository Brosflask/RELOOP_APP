# Reloop

Plastic recycling ecosystem: households, waste collectors, recycling companies, artisans and buyers, with traceable material and MTN MoMo payments.

Laravel 12 · Inertia · React · Tailwind · MySQL

## Run it locally

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# set DB_* and ADMIN_EMAIL / ADMIN_PASSWORD in .env
php artisan migrate:fresh --seed
php artisan test
php artisan serve
```

The server also needs `php artisan queue:work` and `php artisan schedule:run` every minute.

## Module guides

| Module | Owner | Guide |
|---|---|---|
| Foundation: users, roles, sign-in, layout | Developer 1 | [docs/developer-1-guide.md](docs/developer-1-guide.md) |
| Collection and traceability | Developer 2 | |
| Recycling, inventory and marketplace | Developer 3 | |
| Orders, payments and admin | Developer 4 | [docs/developer-4-guide.md](docs/developer-4-guide.md) |

All work goes through pull requests into `dev`. Never push to `main` directly.
