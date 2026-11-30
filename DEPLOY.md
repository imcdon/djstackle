# DJ's Tackle — deploy

**Live:** https://djstackle.com  
**Repo:** public GitHub (this tree). Secrets never live in git.  
**Domain registrar:** Ecwid (keep it — DNS/nameserver cutover only).  
**Hosting:** Reclaim cPanel (document root = this repo root).

Brand assets live in `assets/img/`. Shop module is vendored at `shared/shop/` (includes Composer `vendor/` for cPanel).

## Secrets (public repo)

`includes/shop-config.php` is **gitignored**. On every environment:

1. Copy `includes/shop-config.example.php` → `includes/shop-config.php`
2. Fill Square + SMTP. Never commit that file.

Also ignored: `data/`, `*.sqlite`, `.env`, logs.

## One-time setup (server)

1. Create `includes/shop-config.php` from the example.
2. Square Developer app:
   - Application ID → `square_application_id`
   - Access token → `square_token`
   - Location ID → `square_location_id`
   - `square_environment` = `production` for live
3. SMTP (Gmail App Password for `djstackle20@gmail.com` or other SMTP) in `smtp` — required for contact, dealer, and order emails.
4. Catalog:
   - Empty DB: `php bin/seed-local.php` **or** with Square: `php shared/shop/bin/seed-sandbox.php --replace` then `php bin/sync-catalog.php`
   - Jig color photos: `php bin/sync-product-images.php` (also runs at end of `sync-catalog.php`)
5. Webhooks (production): `payment.updated`, `inventory.count.updated`, `catalog.version.updated`  
   URL: `https://djstackle.com/square-webhook.php` — paste signature key into config.
6. cPanel cron (hourly):  
   `php $HOME/path/to/djstackle/bin/abandoned-carts.php`
7. Gift cards: Square Dashboard purchase URL → `gift_card_purchase_url`.
8. Apple Pay: register `djstackle.com` in Square → save association file as  
   `.well-known/apple-developer-merchantid-domain-association`

## Reclaim hosting

1. cPanel → add `djstackle.com` (+ `www`).
2. Set **document root** to the clone root (folder with `index.php` and `shared/shop`).
3. Clone or pull this GitHub repo into that directory (cPanel Git Version Control, or SSH `git pull`).
4. Create server-only `includes/shop-config.php`.
5. Note Reclaim **nameservers** and/or account **A-record IP**.
6. After DNS resolves: AutoSSL / Let’s Encrypt.

## Ecwid DNS cutover (keep Ecwid as registrar)

No domain transfer / EPP.

1. Finish Reclaim deploy + `shop-config.php` first (temporary URL or pre-DNS).
2. In Ecwid domain DNS for `djstackle.com`, either:
   - **Nameservers:** set Reclaim’s nameservers, then manage DNS in Reclaim; or
   - **Records:** apex **A** → Reclaim IP; **www** → A or CNAME per Reclaim; remove old Ecwid storefront hosts.
3. Leave MX alone unless you are moving email (site mail uses Gmail SMTP for `djstackle20@gmail.com`).
4. Verify apex + `www` resolve to Reclaim; confirm HTTPS and apex redirects.
5. Disconnect Ecwid’s hosted storefront from `djstackle.com` so traffic is not split.

## Production checklist

Run `php bin/production-ready-check.php` on the server.

1. `site_url` = `https://djstackle.com`
2. Production Square credentials + webhook key
3. Working SMTP
4. Change `admin_password_hash`
5. Sync catalog + images
6. Cron for abandoned carts
7. One small live card order → Dashboard + email + stock → refund
8. Contact form → owner inbox

## Checkout

On-site Web Payments SDK (card, Apple Pay, Google Pay, Cash App Pay, gift cards). Coupons = Square Discount **name**.

## Demo mode

If `square_token` is `REPLACE_ME`, checkout creates a local demo payment. Coupon `DEMO10` = 10% off in demo mode.
