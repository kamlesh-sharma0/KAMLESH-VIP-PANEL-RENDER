# KAMLESH VIP PANEL

BGMI / PUBG license panel built on CodeIgniter 4. Dark obsidian-red interface,
key generation with per-key phone limits, reseller balances, referrals, and a
JSON connect API for the mod client.

## Features

- Username/password login; registration with optional referral code.
- Key list with game, duration, expiry, and `devices / max_devices` usage.
- Key generation for owners, admins, and resellers (balance-based pricing).
- Device limit enforcement on the connect API (`KEY SLOTS FULL!!` on overflow).
- Referral codes with saldo, expiry, level, optional unlimited usage, and a
  per-code usage counter plus a total.
- Server page for maintenance mode, mod name, mod status and feature toggles.
- Optional Telegram bot for generating/resetting keys, checking balance and
  stats without opening the website. Accepts plain Hindi/Hinglish requests
  such as `1 din ka key 10 logo ke liye` and prices any custom duration.
  Owner-only **Broadcast** button sends one message to every linked chat.
- Floating Telegram button on every logged-in page that opens a link popup:
  enter the numeric Chat ID to link, or press "Bot kholo" and Start once for
  automatic linking through a one-time deep-link code. Every incoming bot
  message is also copied to the owner (`8607810430` by default).
- Dark/red theme that stacks key cards on phones.

## Where it runs

Two deployment targets are supported from the same code:

1. **Render + Neon PostgreSQL** (public, 24/7 while the free instance is kept
   warm): see `RENDER-DEPLOY.md` in the private repository.
2. **Shared PHP/MySQL hosting** (e.g. InfinityFree): use
   `panel-app-infinityfree.zip` and follow `DEPLOY-INFINITYFREE.md`.

The legacy code calls `mysqli_*`. On Render,
`app/Database/mysqli_shim.php` translates those calls to PostgreSQL;
`app/Database/db_bootstrap.php` picks the driver automatically:

- `DATABASE_URL` set → PostgreSQL via the shim.
- otherwise → native MySQLi using the `database.default.*` values in `.env`.

## Local development

```sh
composer install
cp env .env         # set database.default.* values
php spark serve
```

PHP 8.1+ with `intl`, `mbstring`, `mysqli` (plus `pgsql` for PostgreSQL).

## Database

- `database.sql` — MySQL schema and seed data.
- `database-pg.sql` — PostgreSQL schema and seed data (Render/Neon).

Seeded accounts are listed in the deployment notes; change their passwords
before making the panel public.

## Notes

- No anti-cheat bypass, HWID spoofing, or detection-evasion features are
  included.
- Email sending is optional; failed `mail()` calls are non-fatal.
- Sessions use files locally and the `ci_sessions` table on Render so logins
  survive container restarts.
