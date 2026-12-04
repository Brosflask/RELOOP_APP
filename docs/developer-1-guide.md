# ♻️ Reloop · Platform Foundation

**Users, roles, sign-in and the shared app shell**, owned by **Developer 1 (Lead): Tracy-Phyron Jinor** ([@Phyron-gif](https://github.com/Phyron-gif)), completed together with Developer 4 (Rydwan Elvis Da Silva).

This is the base every other module builds on: households, collectors, recyclers, artisans and buyers sign up here, every protected page checks it, and every page sits inside its layout.

<p align="center">
  <img src="developer-1/screenshots/welcome.png" alt="Reloop landing page" width="49%">
  <img src="developer-1/screenshots/register.png" alt="Sign-up with role picker" width="49%">
</p>

| | |
|---|---|
| **Module** | Platform foundation and auth |
| **Owner** | Developer 1: Tracy-Phyron Jinor (completed with Developer 4: Rydwan Elvis Da Silva) |
| **Branch** | `feature/authentication` → PR into `dev` |
| **Stack** | Laravel 12+ · PHP 8.2+ · MySQL 8 |
| **Built on** | Laravel Breeze (React) + Inertia + Tailwind + Ziggy |
| **Tests** | 4 test files, 51 tests with Breeze's own, all passing |

---

## ✨ Part 1 · Users and roles: what changed from the first draft

| First draft | Now | Why |
|---|---|---|
| One `role` enum column on `users` | `roles` + `role_user` tables | One person can be a household **and** a buyer. Agreed DB decision #3. |
| 4 roles (no artisan, no buyer) | 6 roles in `App\Enums\RoleName` | Artisans and buyers are core participants. |
| Migration dated `2026_11_26` | `0001_01_01_000000` (users), `2026_11_21_1000xx` (roles) | Users must exist before collection, listings and orders, which all point at `users.id`. |
| `is_verified` boolean | `email_verified_at`, `phone_verified_at` | Shows *when* it was verified. Business verification gets its own `verifications` table later. |
| `role` mass-assignable | Roles only via `assignRole()`; `active_role` via `switchRole()` | Stops a sign-up form from posting `role=admin`. |
| — | `suspended_at` | Admin user management can block an account without deleting its history. |
| — | Phone saved as `233XXXXXXXXX` | Same format MTN MoMo uses, so payments can pre-fill it. |

---

## 🖥️ Part 2 · Sign-in, sign-up and the app shell

| Screen | What it does |
|---|---|
| **Landing page** `/` | Explains Reloop in one screen: the five participants in order, and three promises (traceability, many roles, verified MoMo payments). |
| **Sign up** `/register` | Role picker cards (pick one or more, never admin), name, email, optional MoMo phone, password. The first role picked becomes the active one. |
| **Log in** `/login` | Split screen with Reloop branding. Suspended accounts are refused here too. |
| **Dashboard** `/dashboard` | Not a page: it redirects to the active role's dashboard (`buyer.dashboard`, `recycler.dashboard`, …). A user with no role gets a "choose a role" page. |
| **Profile and roles** `/profile` | See your roles, add another everyday role, edit name, email and phone, change password, delete account. |
| **App shell** | `AuthenticatedLayout`: logo, the active role's menu, the **role switcher**, user menu, flash messages, and a phone menu. |

<p align="center">
  <img src="developer-1/screenshots/profile.png" alt="Profile page inside the app shell, with role menu and role switcher" width="64%">
  <img src="developer-1/screenshots/phone-menu.png" alt="Phone menu after switching to buyer" width="27%">
</p>

### Menus live in one file

Each role's menu is in `resources/js/lib/navigation.js`. To add a link for your module, add one line there; nobody builds their own nav. Links whose route doesn't exist yet are hidden automatically, so the menu never breaks while modules are still being merged.

### What every page receives

`HandleInertiaRequests` shares these props, so any page can read them with `usePage().props`:

```js
auth.user         // { id, name, email, email_verified_at }   (never password or phone)
auth.roles        // [{ value: 'household', label: 'Household' }, ...]
auth.active_role  // { value, label, dashboard }   or null
flash             // { success, error }   from ->with('success', '...')
```

These are for showing the right menu only. Access is still decided on the server by `role:` middleware and policies.

### Shared UI components

The 13 components from the Frontend Conventions doc (`Card`, `PageHeader`, `FormField`, `StatusBadge`, `Money`, `Quantity`, `DateTime`, `EmptyState`, `Pagination`, `FlashMessages`, `ConfirmButton`, `SelectInput`, `TextArea`) and `lib/format.js` are included, plus `RoleSwitcher` and `RolePicker`. **Pages from Devs 2, 3 and 4 already import these, so `dev` needs them to build.** Breeze's buttons and inputs are recoloured to Reloop green.

---

## 🗺️ Data model

```mermaid
erDiagram
    users ||--o{ role_user : "holds"
    roles ||--o{ role_user : "granted to"
    users ||--o{ role_user : "assigned_by"

    users {
        bigint id PK
        string name
        string email UK
        string phone UK "233XXXXXXXXX"
        timestamp email_verified_at
        timestamp phone_verified_at
        string password "hashed"
        string active_role "dashboard shown now"
        timestamp suspended_at
    }
    roles {
        bigint id PK
        string name UK "RoleName value"
        string label
    }
    role_user {
        bigint user_id PK,FK
        bigint role_id PK,FK
        bigint assigned_by FK "nullable"
    }
```

### The six roles

| `RoleName` | Label | Lands on |
|---|---|---|
| `household` | Household | `household.collections.index` |
| `collector` | Waste collector | `collector.dashboard` |
| `recycler` | Recycling company | `recycler.dashboard` |
| `artisan` | Artisan | `artisan.dashboard` |
| `buyer` | Buyer | `buyer.dashboard` |
| `admin` | Administrator | `admin.reports.index` (never self-assigned) |

---

## 🔐 How access works

```mermaid
flowchart LR
    A[Request] --> B{Signed in?}
    B -- no --> L[Redirect to login]
    B -- yes --> C{Suspended?}
    C -- yes --> X[403]
    C -- no --> D{"hasRole()?"}
    D -- no --> X
    D -- yes --> P[Policy check] --> OK[Page]
```

**Role switching only changes which dashboard you see.** It never grants anything: every route uses `role:` middleware and every policy calls `hasRole()`. A tampered `active_role` is ignored if the user doesn't actually hold that role.

```php
$user = User::factory()->create()->assignRole(RoleName::Household, RoleName::Buyer);

$user->hasRole(RoleName::Buyer);        // true
$user->hasRole('admin');                // false
$user->hasAnyRole(['recycler', 'buyer']); // true
$user->switchRole('buyer');             // ok
$user->switchRole('admin');             // throws AuthorizationException

Route::middleware(['auth', 'role:recycler,artisan'])->group(...); // any of these roles
```

---

## 📁 Files

```
app/
├── Enums/RoleName.php                      six roles, labels, dashboard routes
├── Models/  Role.php · User.php            roles(), hasRole(), assignRole(), switchRole(), suspend()
├── Rules/GhanaPhone.php                    accepts 024 123 4567, +233…, 233…
└── Http/
    ├── Middleware/
    │   ├── EnsureUserHasRole.php           the `role:` route guard
    │   └── HandleInertiaRequests.php       shares auth.user, roles, active role, flash
    ├── Controllers/
    │   ├── WelcomeController.php           landing page
    │   ├── DashboardController.php         /dashboard → active role's dashboard
    │   ├── Auth/RegisteredUserController.php
    │   └── Profile/  ProfileController · ProfileRoleController · RoleSwitchController
    └── Requests/
        ├── Auth/  LoginRequest (blocks suspended) · RegisterRequest
        └── Profile/  ProfileUpdateRequest · AddRoleRequest · SwitchRoleRequest
bootstrap/app.php                           Inertia middleware, `role` alias, routes/api.php
routes/web.php                              Dev 1 routes + requires every module's route file
routes/console.php                          Dev 2 + Dev 4 scheduled jobs
database/
├── migrations/  users (replaces Laravel's) · roles · role_user
├── factories/UserFactory.php               ->withRole(), ->suspended(), ->unverified()
└── seeders/  DatabaseSeeder · RoleSeeder · AdminSeeder
resources/js/
├── app.jsx                                 "Reloop" titles, green progress bar
├── lib/  navigation.js (menus per role) · format.js
├── Layouts/  AuthenticatedLayout.jsx · GuestLayout.jsx
├── Components/  ApplicationLogo · PrimaryButton · SecondaryButton · TextInput · Checkbox · NavLink · ResponsiveNavLink
├── Components/UI/  13 shared components + RoleSwitcher + RolePicker
└── Pages/  Welcome · Dashboard · Auth/{Login,Register,VerifyEmail} · Profile/{Edit, Partials/RolesForm, Partials/UpdateProfileInformationForm}
tests/Feature/
├── Auth/  UserRolesTest · RegistrationTest · SuspendedLoginTest
└── Profile/RolesAndLayoutTest
developer-1/screenshots/                           pictures used in this README
```

---

## 🚀 Install

1. Start from the latest `dev` on a new branch:
   ```bash
   git checkout dev && git pull && git checkout -b feature/authentication
   ```
2. If the Laravel app and Breeze aren't set up yet (repo has no `composer.json`):
   ```bash
   composer create-project laravel/laravel:^12.0 reloop-app   # then move its files into the repo
   composer require laravel/breeze --dev
   php artisan breeze:install react                            # JavaScript, not TypeScript
   ```
   Breeze installs Inertia, React, Tailwind and Ziggy. Keep everything it creates **except** what this package replaces.
3. **Delete** two Breeze files that moved into `Profile/`:
   ```bash
   rm app/Http/Controllers/ProfileController.php app/Http/Requests/ProfileUpdateRequest.php
   ```
4. Copy every file from this package into the same path, **overwriting** Breeze's versions. Don't keep two users migrations. Leave `docs/screenshots` out of the repo if you prefer.
5. In `.env` (never commit it):
   ```env
   APP_NAME=Reloop
   ADMIN_NAME="Reloop Admin"
   ADMIN_EMAIL=you@example.com
   ADMIN_PASSWORD=a-long-random-password
   ```
6. Run:
   ```bash
   npm install && npm run build
   php artisan migrate:fresh --seed
   php artisan test
   ```
7. Commit from your own GitHub account and open a PR into **`dev`**.

> `routes/web.php` requires every module's route file. They're all on `dev` already. If you test on a branch without them, comment out the missing `require` lines, but don't commit that.

---

## 🤝 What other modules rely on

| Needed by | Item | Status |
|---|---|---|
| Everyone | `User::roles()`, `hasRole(RoleName\|string)`, `assignRole()` chainable | ✅ here |
| Everyone | `RoleName` with all six roles | ✅ here |
| Everyone | `role` middleware alias | ✅ here |
| Dev 4 | `bootstrap/app.php` loads `routes/api.php` | ✅ here |
| Dev 2, Dev 4 | `routes/console.php` registers their schedules | ✅ here |
| Everyone | `web.php` requires `auth.php`, `collection.php`, `traceability.php`, `recycling.php`, `marketplace.php`, `orders.php`, `payments.php`, `admin.php` | ✅ here |
| Everyone | Named `login` route, registration with role picker | ✅ here |
| Everyone | Inertia + React + Ziggy, pages in `resources/js/Pages` | ✅ here (via Breeze) |
| Everyone | `HandleInertiaRequests` sharing `auth.user`, roles, active role and flash | ✅ here |
| Everyone | `AuthenticatedLayout` with `header` prop and role switcher | ✅ here |
| Everyone | Shared `Components/UI/*` and `lib/format.js` that module pages import | ✅ here |
| Admin | User management (`/admin/users`: search, suspend, reinstate, grant and remove roles) in the Dev 1 section of `routes/admin.php` | ✅ here |
| Everyone | `AuditService::record(?int $userId, string $action, object $subject, array $metadata)`, owned by Dev 4, shown at `/admin/audit-log` | ✅ here |

---

<sub>Reloop · plastic recycling ecosystem · Laravel + Inertia + React + Tailwind + MySQL</sub>
