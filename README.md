# ♻️ Reloop

**Plastic collection, recycling and a marketplace for recycled products in Ghana, with every kilogram traced from a household's bin to a finished product.**

Reloop puts the whole recycling chain on one platform. Households book pickups. Waste collectors weigh what they collect and send it to recyclers in batches. Recycling companies process the batches into material lots and sell them. Artisans turn those lots into products. Buyers pay with MTN Mobile Money. Every step is a linked record, so any product can show where its plastic came from.

<p align="center">
  <img src="docs/screenshots/welcome.png" alt="Reloop landing page" width="100%">
</p>

| | |
|---|---|
| **Live app** | [reloopapp-production.up.railway.app](https://reloopapp-production.up.railway.app). Hosted on a free Railway trial that runs until about **3 January 2027**. After that the link may stop working until the app is moved (see [Deploy online](#deploy-online)). |
| **Stack** | Laravel 12 · PHP 8.3+ · Inertia.js 2 · React 18 · Tailwind CSS 3 · MySQL 8 |
| **Payments** | MTN MoMo Collection API (verified with MTN before an order counts as paid), plus a manual option where the seller confirms |
| **Works on** | Phones first (installable as an app), tablets and desktops |
| **Tests** | 295 automated tests, all passing |
| **Documentation** | [Full technical documentation (PDF)](docs/Reloop-Technical-Documentation.pdf) |

---

## 📱 Screenshots

<p align="center">
  <img src="docs/screenshots/household-home-phone.png" alt="Household home" width="24%">
  <img src="docs/screenshots/collector-home-phone.png" alt="Collector home" width="24%">
  <img src="docs/screenshots/recycler-home-phone.png" alt="Recycler home" width="24%">
  <img src="docs/screenshots/journey-phone.png" alt="A product's journey" width="24%">
</p>

<p align="center">
  <img src="docs/screenshots/marketplace.png" alt="Marketplace" width="49%">
  <img src="docs/screenshots/listing.png" alt="Listing page with traceability" width="49%">
</p>

<p align="center">
  <img src="docs/screenshots/admin-home.png" alt="Admin home" width="49%">
  <img src="docs/screenshots/admin-reports.png" alt="Admin reports" width="49%">
</p>

---

## ✨ What each person can do

| Role | Main features |
|---|---|
| **Household** | Request a pickup (plastic types, rough weight, address, preferred time) · confirm or dispute the weight the collector recorded · follow the community feed |
| **Waste collector** | Take pickup jobs · weigh and record each plastic type · record walk-in drop-offs · group confirmed records into batches · merge batches · send them to a recycler |
| **Recycling company** | Receive or reject batches · record processing runs (input, output lots, loss) · manage lots and stock · sell raw material |
| **Artisan** | Buy recycled material (the materials shelf is only for artisans and recyclers) · list products linked to the lots they were made from · public maker page |
| **Buyer** | Browse, search and filter finished products · message sellers · negotiate with offers · order and pay with MoMo · confirm delivery · review and complain |
| **Admin** | Check IDs of collectors, recyclers and artisans · manage users (suspend, roles) · assign pickups and settle weight disputes · monitor payments · resolve complaints and disputes · moderate reviews · reports and CSV export · audit log |

One account can hold several roles (for example artisan and buyer) and switch between them. Add a role under Profile → Roles; never create a second account.

**Stories:** everyone except admins can share a story for 24 hours: words on a colour card they pick (charcoal, slate, sand, sage, forest, terracotta, plum, ocean, two soft gradients or Reloop green), or a photo with a caption. Sellers can tag one of their products. Others react with ♻️ 💚 👏 🔥; authors see views and reactions; admins can remove stories (audited).

**Community and privacy:** nothing a person does appears in the Community feed without their consent. In Profile → Community sharing they pick *Ask me each time* (the default: new pickups, recycling runs and products wait at the top of Community as "Share this?" cards that only they can see), *Post my activity automatically*, or *Never show my activity*. Anything shared can be taken back from the ⋯ menu. People can also write their own posts (text, an optional photo, and for sellers an optional product tag); authors delete their own posts and admins can remove any post (audited).

**Traceability:** every product has a public "journey" page: sorted at home → picked up → recycled → made by hand, showing areas and dates (never household names).

---

## 🏗️ How it is built

- **One Laravel app, one React frontend, one MySQL database** (a modular monolith). Laravel owns all business rules, validation, authorisation, payments and the database. React (through Inertia) only renders pages.
- **Each module** has its own routes file, controllers, services, policies, pages and tests. Modules talk through small agreed contracts (for example `InventoryReservations`) and events.
- **Business rules live in services** that run inside database transactions with row locks, so two collectors can't take the same job and stock can't be sold twice.
- **Stock is a ledger:** every change is a row in `inventory_movements`; stock is calculated from it, never typed in.
- **Payments can't be faked:** a payment is successful only when MTN's own status endpoint confirms it with the right amount. Callbacks and button clicks never mark anything paid.

See the [technical documentation](docs/Reloop-Technical-Documentation.pdf) for the database (46 tables), all 156 endpoints, every service function, and the security measures.

---

## 🚀 Run it locally

**On Windows with XAMPP:** follow [docs/local-setup-windows.md](docs/local-setup-windows.md).

**On macOS or Linux** (PHP 8.3+ with GD, Composer, Node 18+, MySQL 8):

```bash
git clone https://github.com/Brosflask/RELOOP_APP.git && cd RELOOP_APP
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# in .env: set DB_DATABASE / DB_USERNAME / DB_PASSWORD, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan storage:link
SEED_DEMO_DATA=true php artisan migrate:fresh --seed
php artisan serve
```

Open http://127.0.0.1:8000. Keep `APP_URL` in `.env` the same as the address you open, or pictures won't load.

### Demo accounts

With `SEED_DEMO_DATA=true`, the seeder creates one account per role and one complete plastic journey (a pickup, a batch, a recycled lot, a raw-material sale, a finished product and an unpaid order). All use the password `password` (change with `DEMO_PASSWORD`).

| Role | Email |
|---|---|
| Household | `household@demo.reloop.test` |
| Household + buyer | `household2@demo.reloop.test` |
| Waste collector (verified) | `collector@demo.reloop.test` |
| Waste collector (waiting for ID check) | `collector2@demo.reloop.test` |
| Recycling company | `recycler@demo.reloop.test` |
| Artisan + buyer | `artisan@demo.reloop.test` |
| Buyer | `buyer@demo.reloop.test` |
| Admin | the `ADMIN_EMAIL` / `ADMIN_PASSWORD` you set in `.env` |

Email confirmation is off by default (`REQUIRE_EMAIL_VERIFICATION=false`), so new accounts work straight away without a mail server. Admins can also confirm a person's email by hand from the user's admin page. To require it, set `REQUIRE_EMAIL_VERIFICATION=true` once mail is set up (with `MAIL_MAILER=log`, the confirmation link is written to `storage/logs/laravel.log`).

### Tests

```bash
php artisan test
```

### Payments

`PAYMENTS_DRIVER=manual` (no MTN account needed): the buyer pays the seller directly and the seller confirms. `PAYMENTS_DRIVER=mtn_momo`: real MTN MoMo requests (sandbox keys via `php artisan momo:sandbox-user`; see [docs/developer-4-guide.md](docs/developer-4-guide.md)).

### Background work

On a server, run `php artisan queue:work` and add `* * * * * php artisan schedule:run` to cron (payment checks, offer expiry, unpaid order cancellation, auto-completion, auto-confirmation of weights).

### Deploy online

The live app runs on Railway: a **web** service (the app), a **worker** service (queue and scheduler) and **MySQL**, with uploaded photos on a volume. Step-by-step guide: [docs/deploy-railway.md](docs/deploy-railway.md).

**Hosting time limit.** Railway's free trial gives $5 of credit for 30 days (started 4 December 2026). When it runs out the services stop, and the database is kept for 30 more days. To keep the app online, either upgrade to Railway Hobby ($5 a month) or move it to a free server such as Oracle Cloud Always Free. The guide's "Moving later" section explains how; no code changes are needed.

---

## 👥 Team

| Module | Developer | What they built |
|---|---|---|
| Platform foundation | Developer 1 · Tracy-Phyron Jinor | Sign-up and login, multiple roles and role switching, profiles, ID verification, admin user management, layouts and navigation, community feed, installable app, deployment of the live app on Railway |
| Collection and traceability | Developer 2 · Curtis Atudedam Asizem | Pickup requests, collector jobs, weighing and confirmation, batches, recycler receipt, material lineage, traceability pages |
| Recycling and marketplace | Developer 3 · Richmond Kojo Aboagye | Recycler dashboard, processing records, material lots, inventory ledger, listings, marketplace search and filters |
| Orders, payments and admin | Developer 4 · Rydwan Elvis Da Silva | Messaging and offers, orders, MTN MoMo and manual payments, reviews and complaints, admin reports, transaction monitoring, audit log |

Module guides: [Developer 1](docs/developer-1-guide.md) · [Developer 4](docs/developer-4-guide.md)

### Commit history

| Developer | Commits | Pull requests merged |
|---|---|---|
| Developer 1 · Tracy-Phyron Jinor | 14 | 10 |
| Developer 2 · Curtis Atudedam Asizem | 6 | 4 |
| Developer 3 · Richmond Kojo Aboagye | 7 | 0 |
| Developer 4 · Rydwan Elvis Da Silva | 19 | 5 |

The full list, commit by commit, is in [docs/commit-history.md](docs/commit-history.md).

**AI assistance:** parts of this codebase were written with the help of Claude (Anthropic). Commits made with its help show "Claude" as author or co-author. Every team member reviewed and is responsible for the code in their module.

---

## 🔀 Git workflow

`main` holds the submitted, stable version. `dev` is where modules are integrated. Every change arrives through a pull request into `dev`; `dev` is merged into `main` for releases.
