# DJ's Tackle — deploy

**Local:** http://localhost/webstar-business-solutions/clients/djstackle/  
**Staging (Path A):** https://webstarbusinessservices.com/clients/djstackle/  
**Live:** https://djstackle.com (document root = this folder or a synced copy)

Brand assets live in `assets/img/` (`logo-nav.png`, `logo-full.png`, `favicon.png`). Rebuild transparent PNGs with `php`/`python bin/make-logo-pngs.py` if source JPGs change.

## One-time setup

1. Copy `includes/shop-config.example.php` → `includes/shop-config.php` (gitignored).
2. Create a [Square Developer](https://developer.squareup.com/) app:
   - **Application ID** → `square_application_id` (required for on-site Web Payments SDK)
   - Access token → `square_token`
   - Sandbox location ID → `square_location_id`
   - Set `square_environment` to `sandbox` while testing
3. Seed catalog:
   - **Without Square yet:** `php bin/seed-local.php` (loads `seed/catalog.php`)
   - **With Square:** `php ../shared/shop/bin/seed-sandbox.php --replace` then `php bin/sync-catalog.php`  
     Creates items, Size/Color options, Michigan 6% sales tax, and stock.  
     Once the owner manages items in the Square Dashboard, stop running the seed — just `sync-catalog.php`.
   - **Product photos (from live Ecwid CDN URLs in `seed/catalog.php`):**  
     `php bin/import-product-images.php` (downloads primary images into `seed/images/`; add `--force` to refresh)  
     then `php bin/upload-product-images-to-square.php` (one primary image per Square ITEM; matches Ecwid-style item names to seed families)  
     then `php bin/sync-catalog.php` so SQLite picks up Square image URLs.  
   - **Jig color photos on the website:** files live in `assets/img/products/jigs/` and are mapped in `seed/catalog.php` (`color_images`). After catalog sync run `php bin/sync-product-images.php` (also runs automatically at the end of `sync-catalog.php`) so each Color variation gets its local photo.
4. Webhooks (sandbox or production): subscribe to  
   `payment.updated`, `inventory.count.updated`, `catalog.version.updated`  
   Notification URL must match `square_webhook_notification_url` exactly. Paste signature key into config.
5. **SMTP in `shop-config.php`** — required for order emails (one customer confirmation + owner/CC alert with packing slip and invoice links).  
   Set `order_print_hmac_secret` to a long random string (`php bin/generate-order-print-secret.php`). Without it, print links in email are omitted.
6. Optional **admin 2FA:** `php bin/setup-admin-2fa.php` → add `admin_totp_secret` to `shop-config.php`.
7. **Legacy:** Square’s Payments API does not replace your site confirmation email. Without SMTP, messages go to `data/mail.log` only.
8. cPanel cron (hourly):  
   `php $HOME/.../clients/djstackle/bin/abandoned-carts.php`
9. Gift cards: enable Square Gift Cards in the Dashboard (selling + accepting). Purchase URL → `gift_card_purchase_url` (production eGift: `https://app.squareup.com/gift/MLPZ0ZPTA8FYA/order`). Redemption is on-site checkout (Web Payments SDK gift card field).
10. **Apple Pay (production / HTTPS only):**  
   Developer Console → app → Apple Pay → add `djstackle.com` → download the association file → save as  
   `clients/djstackle/.well-known/apple-developer-merchantid-domain-association` (no extension).  
   Cannot be tested on localhost HTTP.

## Checkout

Checkout is **on-site** (no Square redirect). Card, Apple Pay, Google Pay, Cash App Pay, and gift cards via the Web Payments SDK. Orders still fulfill in the Square Dashboard.

**Coupons:** create a Discount in Square Dashboard → Items → Discounts. The discount **name** is the coupon code buyers enter (case-insensitive).

## Deploy via Webstar

1. Push to `main` on the Webstar repo.
2. cPanel → Git → Update + Deploy (`.cpanel.yml` creates `clients/djstackle`).
3. On the server, ensure `includes/shop-config.php` exists (never deploy secrets from git).
4. Staging is HTTP Basic gated via Client Portal credentials; `djstackle.com` is public.

## Production cutover

Run `php bin/production-ready-check.php` anytime to see what's still blocked.

1. On the **live server** copy of `includes/shop-config.php` (never git):
   - `square_environment` = `production`
   - Production Application ID (`sq0idp-…`), access token, location ID
   - `site_url` = `https://djstackle.com`
   - Webhook signature key for the production notification URL
2. Point `djstackle.com` document root at this PHP shop (or reverse-proxy / sync). Staging stays at Path A under webstarbusinessservices.com.
3. Developer Dashboard → Webhooks (production): `payment.updated`, `inventory.count.updated`, `catalog.version.updated` → `https://djstackle.com/square-webhook.php`.
4. Apple Pay: add `djstackle.com` → save association file under `.well-known/` (see README there).
5. `php bin/sync-catalog.php` against production catalog (seed only if empty).
6. Change `admin_password_hash`; run [SECURITY-CHECKLIST.md](../SECURITY-CHECKLIST.md).
7. Place one small real card order, confirm Dashboard + email + stock, then refund.
8. Staging Basic Auth: client user `djstackle` is registered in `library/portal-clients.php` (password in your password manager — hash only in git).

## Sandbox test values

| Method | Value |
|--------|--------|
| Card | `4111 1111 1111 1111`, CVV `111`, any future expiry, any ZIP |
| Card (API token) | `cnon:card-nonce-ok` |
| Card declined | `cnon:card-nonce-declined` |
| Gift card | `7783 3200 0000 0000` (or token `cnon:gift-card-nonce-ok`) |
| Cash App (API) | `wnon:cash-app-ok` |

`php bin/e2e-smoke.php` places a real sandbox charge with `cnon:card-nonce-ok`.

## Chip-Free Walleye Jigs rename (production)

Flagship item must be named exactly **Chip-Free Walleye Jigs (2 pack)** in Square so site sync, seed image fallbacks, and SEO stay aligned.

**Deploy order (SEO-safe):**

1. Deploy site code (includes `.htaccess` 301 from `product/?slug=walleye-jigs-2-pack` → `product/?slug=chip-free-walleye-jigs-2-pack`).
2. In **Square Dashboard**, rename the item to `Chip-Free Walleye Jigs (2 pack)` and paste the Chip-Free description from `seed/catalog.php`.
3. On the server: `php bin/sync-catalog.php` (then color images via `sync-product-images.php` if needed — also runs at end of sync).
4. Smoke test:
   - Old URL returns **301** to the new slug (single hop).
   - Product page title / JSON-LD name show the Chip-Free title.
   - `https://djstackle.com/sitemap.xml` lists the new product loc (priority 0.95), not the old slug.
   - Optional: GSC URL Inspection on the old product URL after cutover.

Do **not** run `seed-sandbox.php --replace` on a live managed catalog just to rename — edit the existing Square item.

## Changing prices (jigs or anything else)

1. Edit **`seed/catalog.php`** (`price_by` / `price_cents`).
2. Regenerate: `php bin/export-products-csv.php` → upload **`seed/products-square-import.csv`** or **`seed/products-square-import.xlsx`** (matches `square-item-import-template.xlsx`).
3. Import in **Square Dashboard** → **Modify Item Library**. Location qty column is **`New Quantity DJS Tackle LLC`** (set in **`seed/square-import.php`** if your template differs).
4. **`https://djstackle.com/admin/`** → **Sync from Square** so the site matches.

**Sold out after importing `products-square-import.csv`?** That file uses a generic `New Quantity` column — Square expects **`New Quantity [your location name]`** exactly as in **Actions → Export library**. The import updates prices but often **drops stock**, so everything looks sold out.

- **Fastest fix (one command on the server):** `php bin/set-inventory.php` — pushes quantities from `seed/catalog.php` to Square via the API (currently **500** per SKU).
- **Spreadsheet fix:** Export library from Square → `php bin/merge-seed-into-square-export.php your-export.csv` → import the `*-from-seed.csv` with **Modify Item Library**.

Live checkout reads **Square**, not the seed file. Blank **Token** columns in the repo CSV are normal; use Square’s **Modify** import if you are updating an existing library (often after exporting from Square first so tokens match).

## Site / Ecwid reviews (SQLite)

One-time on the server (after catalog sync so product IDs exist):

`php bin/import-ecwid-reviews.php`

Source data: `seed/reviews-site.php` (Facebook copy lives in `seed/reviews-facebook.php` for the home marquee / product page overlays — not imported to SQLite). Safe to re-run (skips duplicates). Reviews live in `data/shop.sqlite` (not git).

## Orders & fulfillment

**Square Dashboard is the system of record** for payments, receipts, packing, shipping labels, and pickup. This site does not run a fulfillment admin — only catalog sync, reviews, cart recovery, and on-site checkout.

## Demo mode

If `square_token` is `REPLACE_ME`, checkout creates a local demo payment (no Square charge). Coupon `DEMO10` applies 10% off in demo mode.
