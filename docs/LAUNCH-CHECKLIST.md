# Launch checklist

## Infrastructure

- [ ] `composer install --no-dev` on server (or commit vendor for no-SSH hosts)
- [ ] New database: import `database/sql/migration.sql` in phpMyAdmin. Existing database: verified backup, then `php artisan migrate --force`
- [ ] Configure `.env` per [PRODUCTION-ENV-CHECKLIST.md](PRODUCTION-ENV-CHECKLIST.md)
- [ ] Create admin via `ProductionSeeder` or phpMyAdmin
- [ ] PWA icons in `public/icons/`
- [ ] `storage/` and `bootstrap/cache/` writable
- [ ] Docroot → `public/`
- [ ] Hit `/up` — 200 OK

## Security

- [ ] HTTPS works; cookies secure
- [ ] OTP + login rate limits verified
- [ ] Do **not** leave `ALLOW_DEMO_DATA=true` on live after launch. Pre-launch: see [DEMO-DATA.md](DEMO-DATA.md). Launch: `demo:clear --force` then set `ALLOW_DEMO_DATA=false`.

## Core flow smoke test

Automated: `php artisan test` — see [TESTING.md](TESTING.md) (`FullJourneyTest` covers the loop below).

Manual verification on staging:

- [ ] Register → OTP → login
- [ ] KYC submit → admin approve
- [ ] Create wallet
- [ ] Bank deposit → admin approve → balance credited
- [ ] Buy a platform service with the wallet → order in My Orders
- [ ] Admin fulfils the order (or confirms a manual bank transfer order)
- [ ] Fund wallet with Kora Pay test checkout
- [ ] Confirm withdrawals are unavailable

## Kora Pay

- [ ] Save the Kora Pay secret key in Admin → Settings → Payments and enable it.
- [ ] Set the webhook URL to `/webhooks/korapay`.
- [ ] Run one test order and one test wallet funding, then confirm the webhook or return page credits only after verification.

## Operations

- [ ] Backups scheduled
- [ ] Error reporting configured (optional Sentry)
- [ ] `robots.txt` and sitemap live
